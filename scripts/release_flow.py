#!/usr/bin/env python3
"""Decides and publishes releases. Used by .github/workflows/release-pipeline.yml, see docs/releases.md.

    release_flow.py plan      checks everything and prints what would be released (changes nothing)
    release_flow.py notes     writes the release notes
    release_flow.py publish   creates the release, moves the target branch and sets the tag

Only the standard library; configured through environment variables.
"""
import json
import os
import re
import subprocess
import sys
import time
import urllib.error
import urllib.request

# mode -> (source branch, target branch, is pre-release)
MODES = {'beta': ('canary', 'beta', True), 'stable': ('beta', 'main', False), 'bypass': ('canary', 'main', False)}
TYPES = {'beta': 'Beta (Vorabversion)', 'stable': 'Stable', 'bypass': 'Stable (Beta-Bypass)'}
BYPASS_CONFIRMATION = 'BETA-BYPASS'
STABLE_TAG = re.compile(r'^v(\d+)\.(\d+)\.(\d+)$')


class Refused(Exception):
    pass


def env(name, default=''):
    return os.environ.get(name, default).strip()


def git(*args, check=True):
    result = subprocess.run(['git', *args], capture_output=True, text=True)
    if check and result.returncode:
        raise Refused(f"git {' '.join(args)} fehlgeschlagen: {result.stderr.strip()}")
    return result.stdout.strip() if result.returncode == 0 else None


def is_ancestor(older, newer):
    return subprocess.run(['git', 'merge-base', '--is-ancestor', older, newer], capture_output=True).returncode == 0


def api(method, path, body=None, data=None, url=None, content_type='application/json'):
    url = url or f"{env('GITHUB_API_URL', 'https://api.github.com')}/repos/{env('GITHUB_REPOSITORY')}{path}"
    headers = {'Accept': 'application/vnd.github+json', 'Authorization': f"Bearer {env('GH_TOKEN')}", 'User-Agent': 'release-flow'}
    if body is not None:
        data = json.dumps(body).encode()
    if data is not None:
        headers['Content-Type'] = content_type
    try:
        with urllib.request.urlopen(urllib.request.Request(url, data=data, headers=headers, method=method), timeout=600) as response:
            raw = response.read()
            return json.loads(raw) if raw else None
    except urllib.error.HTTPError as error:
        raise Refused(f'GitHub API {method} {path or url}: {error.code} {error.read().decode(errors="replace")[:300]}')


def releases():
    found, page = [], 1
    while True:
        batch = api('GET', f'/releases?per_page=100&page={page}')
        found += batch
        if len(batch) < 100:
            return found
        page += 1


def tags():
    """tag name -> commit it points to (annotated tags are resolved)."""
    lines = git('for-each-ref', 'refs/tags', '--format=%(refname:short) %(objectname) %(*objectname)')
    return {parts[0]: parts[-1] for parts in (line.split() for line in lines.splitlines())}


def number(version):
    return tuple(int(part) for part in version.split('.'))


def require_green_ci(sha):
    """The tests of this very commit must have passed in CI (all databases and a smoke test of the release package)."""
    workflow = env('CI_WORKFLOW', 'ci.yml')
    deadline = time.time() + int(env('CI_WAIT_SECONDS', '1500'))
    while True:
        runs = api('GET', f'/actions/workflows/{workflow}/runs?head_sha={sha}&per_page=20')['workflow_runs']
        if any(run['status'] == 'completed' and run['conclusion'] == 'success' for run in runs):
            return
        running = any(run['status'] != 'completed' for run in runs)
        if not running and runs:
            raise Refused(f"Die CI für {sha[:7]} ist nicht erfolgreich ({runs[0]['conclusion']}). Zuerst beheben, dann erneut starten.")
        if time.time() >= deadline:
            raise Refused(f'Für {sha[:7]} gibt es keinen erfolgreichen CI-Lauf. Den Commit nach canary pushen und die CI abwarten.')
        time.sleep(int(env('CI_POLL_SECONDS', '30')))


def plan():
    mode = env('MODE')
    if mode not in MODES:
        raise Refused(f'Unbekannter Modus: {mode}')
    source, target, prerelease = MODES[mode]
    dry_run = env('DRY_RUN') == 'true'

    if mode == 'bypass' and not dry_run and env('CONFIRM') != BYPASS_CONFIRMATION:
        raise Refused(f'Beta-Bypass nicht bestätigt. Als Bestätigung exakt «{BYPASS_CONFIRMATION}» eingeben.')
    if not dry_run and env('GITHUB_REF', 'refs/heads/main') != 'refs/heads/main':
        raise Refused('Releases nur mit «Use workflow from: main» starten.')

    git('fetch', '--quiet', '--tags', 'origin', '+refs/heads/*:refs/remotes/origin/*')
    sha = git('rev-parse', '--verify', '--quiet', f'refs/remotes/origin/{source}^{{commit}}', check=False)
    if not sha:
        raise Refused(f'Der Quellbranch «{source}» existiert nicht.')
    expected = env('EXPECTED_SHA').lower()
    if expected and (len(expected) < 7 or not sha.startswith(expected)):
        raise Refused(f'«{source}» steht auf {sha[:12]}, erwartet war {expected}. Der Stand hat sich geändert.')

    def file_at(path):
        content = git('show', f'{sha}:{path}', check=False)
        if content is None:
            raise Refused(f'{path} fehlt im Commit {sha[:7]}.')
        return content

    base = file_at('VERSION').strip()
    if not re.fullmatch(r'\d+\.\d+\.\d+', base):
        raise Refused(f'VERSION muss eine Version wie 1.2.3 enthalten (ohne Zusatz), gefunden: {base}')
    wanted = env('VERSION_INPUT').removeprefix('v')
    if wanted and wanted != base:
        raise Refused(f'Angegeben wurde {wanted}, in VERSION auf «{source}» steht {base}. Zuerst VERSION und CHANGELOG.md auf canary anpassen.')
    if not re.search(rf'^## {re.escape(base)}\s*$', file_at('CHANGELOG.md'), re.M):
        raise Refused(f'CHANGELOG.md hat keinen Abschnitt «## {base}».')

    head = git('rev-parse', '--verify', '--quiet', f'refs/remotes/origin/{target}^{{commit}}', check=False)
    if not head:
        raise Refused(f'Der Zielbranch «{target}» existiert nicht.')
    existing = tags()
    published = {r['tag_name']: r for r in releases() if not r['draft']}
    stable_tag = f'v{base}'
    betas = {int(m.group(1)): name for name in existing if (m := re.fullmatch(rf'v{re.escape(base)}-beta\.(\d+)', name))}
    already = False

    if mode == 'beta':
        if stable_tag in existing:
            raise Refused(f'{base} ist schon als Stable veröffentlicht. Zuerst VERSION und CHANGELOG.md auf canary erhöhen.')
        here = sorted(n for n, name in betas.items() if existing[name] == sha)
        if here:
            # A second start for the same commit: finish what is missing, never a second number.
            tag = betas[here[-1]]
            already = tag in published
        else:
            tag = f'v{base}-beta.{max(betas, default=0) + 1}'
    else:
        tag = stable_tag
        if tag in existing:
            if existing[tag] != sha:
                raise Refused(f'{tag} existiert bereits für einen anderen Commit ({existing[tag][:7]}). Tags werden nie überschrieben.')
            already = tag in published
        if mode == 'stable' and not already and not any(existing[name] == sha and name in published and published[name]['prerelease'] for name in betas.values()):
            raise Refused(f'Für {sha[:7]} auf «beta» gibt es kein veröffentlichtes Beta-Release von {base}. Zuerst «Beta-Release» ausführen.')

    stable_versions = [number('.'.join(m.groups())) for name in existing if name != stable_tag and (m := STABLE_TAG.match(name))]
    if stable_versions and number(base) <= max(stable_versions):
        raise Refused(f"{base} ist nicht neuer als die letzte Stable-Version {'.'.join(map(str, max(stable_versions)))}.")

    if not already:
        # Fast-forward only: the target ends up on exactly this commit, without merge commits or force.
        if not is_ancestor(head, sha):
            raise Refused(f'«{target}» enthält Commits, die in «{source}» fehlen. Fast-forward nicht möglich: «{target}» zuerst nach canary mergen.')
        if mode == 'beta' and not is_ancestor('refs/remotes/origin/main', sha):
            raise Refused('«main» enthält Commits, die in «canary» fehlen. Zuerst main nach canary mergen, sonst kann daraus keine Stable werden.')
        if not (dry_run and env('SKIP_CI_CHECK') == 'true'):
            require_green_ci(sha)

    version = tag[1:]
    title = re.sub(r'^#\s*', '', file_at('README.md').splitlines()[0]).strip()
    name = f'{title} v{base} Beta {tag.rsplit(".", 1)[1]}' if prerelease else f'{title} v{base}'
    # Changes are listed since the last release of the same kind that is part of this commit.
    previous = [t for t in existing if t != tag and (STABLE_TAG.match(t) or (prerelease and re.fullmatch(r'v\d+\.\d+\.\d+-beta\.\d+', t)))
                and is_ancestor(existing[t], sha)]
    previous.sort(key=lambda t: int(git('rev-list', '--count', existing[t])))

    return {
        'mode': mode, 'source': source, 'target': target, 'sha': sha, 'base': base, 'version': version, 'tag': tag,
        'name': name, 'prerelease': 'true' if prerelease else 'false', 'channel': 'beta' if prerelease else 'stable',
        'previous': previous[-1] if previous else '', 'already': 'true' if already else 'false',
    }


def changelog_section(sha, base):
    lines, inside = [], False
    for line in git('show', f'{sha}:CHANGELOG.md').splitlines():
        if line.startswith('## '):
            inside = line.strip() == f'## {base}'
        elif inside:
            lines.append(line)
    return '\n'.join(lines).strip()


def commit_groups(previous, sha):
    groups = {'Breaking Changes': [], 'Neue Features': [], 'Bugfixes': [], 'Verbesserungen': [], 'Weitere Änderungen': []}
    span = f'{previous}..{sha}' if previous else sha
    log = git('log', '--no-merges', '--max-count=100', '--format=%h%x1f%s%x1f%b%x1e', span)
    for entry in filter(None, (e.strip() for e in log.split('\x1e'))):
        short, subject, body = (entry.split('\x1f') + ['', ''])[:3]
        match = re.match(r'^(\w+)(\([^)]*\))?(!)?:\s*(.+)$', subject)
        kind, breaking, text = (match.group(1).lower(), match.group(3), match.group(4)) if match else ('', None, subject)
        if breaking or 'BREAKING CHANGE' in body:
            group = 'Breaking Changes'
        elif kind == 'feat':
            group = 'Neue Features'
        elif kind == 'fix':
            group = 'Bugfixes'
        elif kind in ('perf', 'refactor', 'style'):
            group = 'Verbesserungen'
        else:
            group, text = 'Weitere Änderungen', subject
        groups[group].append(f'- {text} ({short})')
    return groups


def notes(release):
    text = []
    if release['mode'] == 'bypass':
        text.append('> **Beta-Bypass:** Dieses Stable-Release stammt direkt aus `canary`. Die Beta-Stufe wurde übersprungen.\n')
    text.append(changelog_section(release['sha'], release['base']))
    for heading, entries in commit_groups(release['previous'], release['sha']).items():
        if entries:
            since = f" seit {release['previous']}" if release['previous'] else ''
            text.append(f'\n### {heading}{since}\n' + '\n'.join(entries))
    text.append('\n---\n| | |\n|---|---|\n' + '\n'.join(f'| {key} | {value} |' for key, value in [
        ('Version', release['version']), ('Typ', TYPES[release['mode']]), ('Quellbranch', f"`{release['source']}`"),
        ('Zielbranch', f"`{release['target']}`"), ('Commit', release['sha']), ('Tag', f"`{release['tag']}`")]))
    return '\n'.join(text) + '\n'


def publish(release, directory, body):
    """Order matters: invisible draft, then branch and tag in one atomic push, then make the draft public."""
    tag, sha, target = release['tag'], release['sha'], release['target']
    files = sorted(os.listdir(directory))
    if not any(f.endswith('.zip') for f in files):
        raise Refused(f'Kein Paket in {directory}.')
    for old in releases():
        if old['tag_name'] == tag:
            if not old['draft']:
                raise Refused(f'Für {tag} gibt es schon ein Release. Es wird nicht ersetzt.')
            api('DELETE', f"/releases/{old['id']}")  # left over from an interrupted run

    draft = api('POST', '/releases', {'tag_name': tag, 'target_commitish': sha, 'name': release['name'], 'body': body,
                                      'draft': True, 'prerelease': release['prerelease'] == 'true'})
    pushed = False
    try:
        upload = draft['upload_url'].split('{')[0]
        for file in files:
            with open(os.path.join(directory, file), 'rb') as handle:
                api('POST', '', data=handle.read(), url=f'{upload}?name={file}', content_type='application/octet-stream')

        refs = [f'{sha}:refs/heads/{target}']
        if tag not in tags():
            git('-c', 'user.name=github-actions[bot]', '-c', 'user.email=41898282+github-actions[bot]@users.noreply.github.com',
                'tag', '-a', tag, sha, '-m', release['name'])
            refs.append(f'refs/tags/{tag}')
        # No --force: git refuses a non fast-forward branch and an existing tag, and --atomic keeps both or neither.
        git('push', '--atomic', 'origin', *refs)
        pushed = True
        head = git('ls-remote', 'origin', f'refs/heads/{target}').split()[0]
        if head != sha:
            raise Refused(f'«{target}» steht nach dem Push auf {head[:7]} statt {sha[:7]}.')
        api('PATCH', f"/releases/{draft['id']}", {'draft': False, 'make_latest': 'false' if release['prerelease'] == 'true' else 'true'})
    except BaseException:
        try:
            api('DELETE', f"/releases/{draft['id']}")
        except Refused as error:
            print(f'::warning::Entwurf konnte nicht entfernt werden: {error}')
        if pushed:
            print(f'::warning::{target} und {tag} sind gesetzt, das Release fehlt noch. Denselben Workflow erneut starten.')
        raise


def main():
    command = sys.argv[1] if len(sys.argv) > 1 else ''
    try:
        if command == 'plan':
            release = plan()
            for key, value in release.items():
                print(f'{key}={value}')
            if env('GITHUB_OUTPUT'):
                with open(env('GITHUB_OUTPUT'), 'a') as handle:
                    handle.writelines(f'{key}={value}\n' for key, value in release.items())
                    handle.write(f'json={json.dumps(release, ensure_ascii=False)}\n')
        elif command == 'notes':
            with open(sys.argv[2], 'w') as handle:
                handle.write(notes(json.loads(env('RELEASE'))))
        elif command == 'publish':
            planned = json.loads(env('RELEASE'))
            # Look again: something may have changed while the package was built or while waiting for approval.
            os.environ['EXPECTED_SHA'] = planned['sha']
            current = plan()
            if current['already'] == 'true':
                print(f"{current['tag']} ist bereits veröffentlicht.")
                return
            if current['tag'] != planned['tag']:
                raise Refused(f"Inzwischen wäre {current['tag']} statt {planned['tag']} an der Reihe. Workflow neu starten.")
            with open(sys.argv[3]) as handle:
                publish(current, sys.argv[2], handle.read())
            print(f"Veröffentlicht: {current['name']} ({current['tag']}, {current['sha'][:7]})")
        else:
            raise Refused(__doc__)
    except Refused as error:
        print(f'::error::{error}')
        sys.exit(1)


if __name__ == '__main__':
    main()

"""End-to-end tests of scripts/release_flow.py against a temporary git remote and a fake GitHub API.
Nothing leaves this machine. Run: python3 -m unittest discover -s tests/release
"""
import json
import os
import subprocess
import sys
import tempfile
import threading
import unittest
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlparse

SCRIPT = Path(__file__).resolve().parents[2] / 'scripts' / 'release_flow.py'


class GitHub(BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass

    def reply(self, status, body=None):
        self.send_response(status)
        self.end_headers()
        if body is not None:
            self.wfile.write(json.dumps(body).encode())

    def do_GET(self):
        state, url = self.server.state, urlparse(self.path)
        if url.path.endswith('/releases'):
            return self.reply(200, state['releases'] if parse_qs(url.query).get('page') == ['1'] else [])
        sha = parse_qs(url.query)['head_sha'][0]
        conclusion = state['ci'].get(sha, state['ci_default'])
        self.reply(200, {'workflow_runs': [{'status': 'completed', 'conclusion': conclusion}] if conclusion else []})

    def do_POST(self):
        state = self.server.state
        body = self.rfile.read(int(self.headers['Content-Length']))
        if self.path.startswith('/upload/'):
            if state['fail_upload']:
                return self.reply(500, {'message': 'broken'})
            release = next(r for r in state['releases'] if str(r['id']) == self.path.split('/')[2].split('?')[0])
            release['assets'].append(self.path.split('name=')[1])
            return self.reply(201, {})
        state['next'] += 1
        release = json.loads(body) | {'id': state['next'], 'assets': [],
                                      'upload_url': f"{self.server.url}/upload/{state['next']}{{?name,label}}"}
        state['releases'].append(release)
        self.reply(201, release)

    def do_PATCH(self):
        if self.server.state['fail_publish']:
            return self.reply(500, {'message': 'broken'})
        release = next(r for r in self.server.state['releases'] if r['id'] == int(self.path.rsplit('/', 1)[1]))
        release.update(json.loads(self.rfile.read(int(self.headers['Content-Length']))))
        self.reply(200, release)

    def do_DELETE(self):
        identifier = int(self.path.rsplit('/', 1)[1])
        self.server.state['releases'] = [r for r in self.server.state['releases'] if r['id'] != identifier]
        self.reply(204)


class ReleaseFlowTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        root = Path(self.temp.name)
        self.remote, self.dev, self.runner = root / 'remote.git', root / 'dev', root / 'runner'
        self.run_git(root, 'init', '--bare', '-b', 'main', str(self.remote))
        self.run_git(root, 'clone', str(self.remote), str(self.dev))
        self.run_git(self.dev, 'checkout', '-b', 'main')
        self.commit('1.0.0', 'Start')
        self.run_git(self.dev, 'push', 'origin', 'main', 'main:beta', 'main:canary')
        self.run_git(self.dev, 'checkout', '-b', 'canary')
        self.run_git(root, 'clone', str(self.remote), str(self.runner))
        self.dist = root / 'dist'
        self.dist.mkdir()
        (self.dist / 'app-1.zip').write_text('zip')

        self.server = ThreadingHTTPServer(('127.0.0.1', 0), GitHub)
        self.server.url = f'http://127.0.0.1:{self.server.server_port}'
        self.server.state = {'releases': [], 'next': 0, 'ci': {}, 'ci_default': 'success', 'fail_upload': False, 'fail_publish': False}
        threading.Thread(target=self.server.serve_forever, daemon=True).start()

    def tearDown(self):
        self.server.shutdown()
        self.server.server_close()
        self.temp.cleanup()

    # helpers

    def run_git(self, cwd, *args):
        return subprocess.run(['git', '-c', 'user.name=t', '-c', 'user.email=t@example.test', *args], cwd=cwd,
                              check=True, capture_output=True, text=True).stdout.strip()

    def commit(self, version, message, branch=None):
        if branch:
            self.run_git(self.dev, 'checkout', branch)
        (self.dev / 'VERSION').write_text(version + '\n')
        (self.dev / 'CHANGELOG.md').write_text(f'# Log\n\n## {version}\n\n- Text zu {version}\n')
        (self.dev / 'README.md').write_text('# Demo App\n')
        (self.dev / 'file.txt').write_text(message)
        self.run_git(self.dev, 'add', '-A')
        self.run_git(self.dev, 'commit', '-m', message)
        return self.run_git(self.dev, 'rev-parse', 'HEAD')

    def develop(self, version='1.1.0', message='feat: Neues'):
        sha = self.commit(version, message)
        self.run_git(self.dev, 'push', 'origin', 'canary')
        return sha

    def flow(self, command, mode, *args, **extra):
        environment = os.environ | {
            'MODE': mode, 'GH_TOKEN': 'x', 'GITHUB_API_URL': self.server.url, 'GITHUB_REPOSITORY': 'o/r',
            'GITHUB_REF': 'refs/heads/main', 'CI_WAIT_SECONDS': '0', 'CI_POLL_SECONDS': '0',
            'DRY_RUN': 'false', 'CONFIRM': '', 'VERSION_INPUT': '', 'EXPECTED_SHA': '', 'GITHUB_OUTPUT': '', 'SKIP_CI_CHECK': '',
        } | extra
        return subprocess.run([sys.executable, str(SCRIPT), command, *args], cwd=self.runner, env=environment, capture_output=True, text=True)

    def plan(self, mode, **extra):
        result = self.flow('plan', mode, **extra)
        self.assertEqual(0, result.returncode, result.stdout + result.stderr)
        return dict(line.split('=', 1) for line in result.stdout.splitlines() if '=' in line)

    def refused(self, mode, text, **extra):
        result = self.flow('plan', mode, **extra)
        self.assertEqual(1, result.returncode, result.stdout)
        self.assertIn(text, result.stdout)

    def release(self, mode, **extra):
        planned = self.plan(mode, **extra)
        notes = Path(self.temp.name) / 'notes.md'
        self.assertEqual(0, self.flow('notes', mode, str(notes), RELEASE=json.dumps(planned)).returncode)
        result = self.flow('publish', mode, str(self.dist), str(notes), RELEASE=json.dumps(planned), **extra)
        return planned, result, notes.read_text()

    def published(self, mode, **extra):
        planned, result, notes = self.release(mode, **extra)
        self.assertEqual(0, result.returncode, result.stdout + result.stderr)
        return planned, notes

    def head(self, branch):
        return self.run_git(self.remote, 'rev-parse', f'refs/heads/{branch}')

    def remote_tags(self):
        return self.run_git(self.remote, 'tag').split()

    # tests

    def test_beta_then_stable_keeps_the_very_same_commit(self):
        sha = self.develop()
        planned, notes = self.published('beta')
        self.assertEqual(('v1.1.0-beta.1', 'Demo App v1.1.0 Beta 1'), (planned['tag'], planned['name']))
        self.assertEqual(sha, self.head('beta'))
        self.assertNotEqual(sha, self.head('main'))
        self.assertIn('### Neue Features', notes)
        self.assertIn('Text zu 1.1.0', notes)
        self.assertIs(True, self.server.state['releases'][0]['prerelease'])
        self.assertIs(False, self.server.state['releases'][0]['draft'])

        planned, notes = self.published('stable')
        self.assertEqual(('v1.1.0', 'Demo App v1.1.0', 'false'), (planned['tag'], planned['name'], planned['prerelease']))
        self.assertEqual(sha, self.head('main'))
        self.assertEqual(['v1.1.0', 'v1.1.0-beta.1'], self.remote_tags())
        self.assertNotIn('Bypass', notes)
        self.assertIs(False, self.server.state['releases'][1]['prerelease'])

    def test_beta_numbers_count_up_and_a_repeat_creates_nothing(self):
        self.develop()
        self.published('beta')
        _, result, _ = self.release('beta')
        self.assertIn('bereits veröffentlicht', result.stdout)
        self.develop(message='fix: Fehler')
        planned, notes = self.published('beta')
        self.assertEqual('v1.1.0-beta.2', planned['tag'])
        self.assertIn('### Bugfixes seit v1.1.0-beta.1', notes)
        self.assertEqual(2, len(self.server.state['releases']))

    def test_stable_needs_a_published_beta_of_exactly_this_commit(self):
        self.develop()
        self.refused('stable', 'kein veröffentlichtes Beta-Release')
        self.run_git(self.dev, 'push', 'origin', 'canary:beta')  # moved by hand, never released
        self.refused('stable', 'kein veröffentlichtes Beta-Release')

    def test_published_versions_are_never_replaced(self):
        self.develop()
        self.published('beta')
        self.published('stable')
        self.assertEqual('true', self.plan('stable')['already'])
        self.develop(message='Ohne neue Version')
        self.refused('beta', 'schon als Stable')
        self.refused('bypass', 'Tags werden nie überschrieben', CONFIRM='BETA-BYPASS')
        self.develop('0.9.0')
        self.refused('beta', 'nicht neuer')

    def test_bypass_needs_confirmation_and_leaves_beta_alone(self):
        sha, beta = self.develop(), self.head('beta')
        self.refused('bypass', 'nicht bestätigt')
        planned, notes = self.published('bypass', CONFIRM='BETA-BYPASS')
        self.assertEqual('v1.1.0', planned['tag'])
        self.assertEqual((sha, beta), (self.head('main'), self.head('beta')))
        self.assertIn('Beta-Stufe wurde übersprungen', notes)

    def test_failed_or_missing_tests_stop_the_release(self):
        sha = self.develop()
        self.server.state['ci'][sha] = 'failure'
        self.refused('beta', 'nicht erfolgreich')
        self.server.state['ci'][sha] = None
        self.refused('bypass', 'keinen erfolgreichen CI-Lauf', CONFIRM='BETA-BYPASS')

    def test_wrong_expectations_are_refused(self):
        sha = self.develop()
        self.refused('beta', 'in VERSION', VERSION_INPUT='2.0.0')
        self.refused('beta', 'erwartet war', EXPECTED_SHA='0' * 12)
        self.refused('beta', 'main', GITHUB_REF='refs/heads/canary')
        self.assertEqual(sha, self.plan('beta', EXPECTED_SHA=sha[:8], VERSION_INPUT='v1.1.0')['sha'])

    def test_diverged_branches_are_reported_not_forced(self):
        self.develop()
        self.commit('1.0.1', 'Hotfix direkt auf main', branch='main')
        self.run_git(self.dev, 'push', 'origin', 'main')
        self.refused('bypass', 'Fast-forward nicht möglich', CONFIRM='BETA-BYPASS')
        self.refused('beta', 'main nach canary mergen')

    def test_a_failed_upload_leaves_nothing_behind(self):
        self.develop()
        before = self.head('beta')
        self.server.state['fail_upload'] = True
        _, result, _ = self.release('beta')
        self.assertEqual(1, result.returncode)
        self.assertEqual(([], [], before), (self.server.state['releases'], self.remote_tags(), self.head('beta')))

    def test_an_interrupted_publication_is_finished_by_running_again(self):
        sha = self.develop()
        self.server.state['fail_publish'] = True
        _, result, _ = self.release('beta')
        self.assertEqual(1, result.returncode)
        self.assertEqual(([], ['v1.1.0-beta.1'], sha), (self.server.state['releases'], self.remote_tags(), self.head('beta')))
        self.server.state['fail_publish'] = False
        planned, _ = self.published('beta')
        self.assertEqual('v1.1.0-beta.1', planned['tag'])
        self.assertEqual(1, len(self.server.state['releases']))


if __name__ == '__main__':
    unittest.main()

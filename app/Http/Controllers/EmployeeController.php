<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\Components;
use App\Services\Onboarding;
use App\Services\Profiles;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Roster of a company: add, import, invite, approve and remove people. */
class EmployeeController extends Controller
{
    public const IMPORT_MAX = 200;

    public function __construct(private Onboarding $onboarding, private Profiles $profiles) {}

    private function company()
    {
        abort_unless($this->org()->isCompany(), 404);

        return $this->org();
    }

    private function employee(Employee $employee): Employee
    {
        abort_unless($employee->organization_id === $this->company()->id && $employee->status !== 'offboarded', 404);

        return $employee;
    }

    public function index(Request $request)
    {
        $company = $this->company();

        return view('company.team', [
            'company' => $company,
            'settings' => $company->companySettings(),
            'employees' => Employee::with('user', 'profile')->where('organization_id', $company->id)->where('status', '!=', 'offboarded')
                ->when($request->query('q'), fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")))
                ->orderByRaw("case status when 'requested' then 0 when 'invited' then 1 else 2 end")->orderBy('name')->paginate(30)->withQueryString(),
            'seats' => [$this->limits()->usage($company, 'employees'), $this->limits()->limit($company, 'employees')],
            'own' => Employee::where(['organization_id' => $company->id, 'user_id' => $request->user()->id])->first(),
        ]);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'not_regex:#://|www\.#i'],
            'job_title' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
        ];
    }

    /** Only ids that exist among the company links. */
    private function linkIds(Request $request): array
    {
        return array_values(array_intersect((array) $request->input('link_ids', []), array_column($this->org()->companySettings()['links'], 'id')));
    }

    public function store(Request $request)
    {
        $company = $this->company();
        $data = $request->validate($this->rules() + ['email' => 'required|email|max:190']);
        $this->profiles->ensureAllowed($data);
        $employee = $this->onboarding->add($company, $data + ['link_ids' => $this->linkIds($request)]);
        if ($request->boolean('publish')) {
            $this->onboarding->publish($employee, $request->user()->id);
        }
        $link = $this->onboarding->invite($employee, $request->user(), $request->boolean('send'));
        $this->audit('employee.added', ['email' => $employee->email]);
        $back = $request->boolean('wizard') ? redirect('/company/setup?step=team') : redirect('/company/team');

        return $link
            ? $back->with('status', __(':name wurde erfasst. Gib den Einladungslink weiter.', ['name' => $employee->name]))->with('invite_links', [[$employee->name, $employee->email, $link]])
            : $back->with('status', __(':name wurde eingeladen.', ['name' => $employee->name]));
    }

    /** One person per line: name; e-mail; position; phone; department. Comma and tab work too. */
    public function import(Request $request)
    {
        $company = $this->company();
        $request->validate(['list' => 'nullable|string|max:40000', 'file' => 'nullable|file|max:256']);
        $text = $request->file('file') ? (string) file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('list');
        if (! mb_check_encoding($text, 'UTF-8')) {
            // Excel on Windows exports CSV in this encoding.
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $lines = preg_split('/\r\n|\r|\n/', preg_replace('/^\x{FEFF}/u', '', $text), -1, PREG_SPLIT_NO_EMPTY);
        if (! $lines) {
            throw ValidationException::withMessages(['list' => __('Die Liste ist leer.')]);
        }
        if (count($lines) > self::IMPORT_MAX) {
            throw ValidationException::withMessages(['list' => __('Höchstens :max Zeilen pro Durchgang.', ['max' => self::IMPORT_MAX])]);
        }

        $added = 0;
        $errors = [];
        $links = [];
        foreach ($lines as $number => $line) {
            $separator = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
            $cells = array_map('trim', str_getcsv($line, $separator, '"', ''));
            // Skip the header row of a spreadsheet export.
            if ($number === 0 && ! str_contains($line, '@') && preg_match('/name|mail/i', $line)) {
                continue;
            }
            $row = array_combine(['name', 'email', 'job_title', 'phone', 'department'], array_slice(array_pad($cells, 5, ''), 0, 5));
            $validator = validator($row, $this->rules() + ['email' => 'required|email|max:190']);
            try {
                if ($validator->fails()) {
                    throw new ValidationException($validator);
                }
                $this->profiles->ensureAllowed($row);
                $employee = $this->onboarding->add($company, $row + ['link_ids' => $this->linkIds($request)]);
                if ($request->boolean('publish')) {
                    $this->onboarding->publish($employee, $request->user()->id);
                }
                if ($link = $this->onboarding->invite($employee, $request->user(), $request->boolean('send'))) {
                    $links[] = [$employee->name, $employee->email, $link];
                }
                $added++;
            } catch (ValidationException $e) {
                $errors[] = __('Zeile :line: :error', ['line' => $number + 1, 'error' => collect($e->errors())->flatten()->first()]);
            }
        }
        $this->audit('employee.imported', ['count' => $added]);

        $done = redirect('/company/team')->with('status', trans_choice(':count Person erfasst.|:count Personen erfasst.', $added, ['count' => $added]))
            ->with('invite_links', $links);

        return $errors ? $done->withErrors($errors) : $done;
    }

    /** The roster as a spreadsheet. */
    public function export()
    {
        $company = $this->company();
        // Cells starting like a formula would be executed by spreadsheet programs.
        $cell = fn (?string $v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        $rows = Employee::with('profile')->where('organization_id', $company->id)->where('status', '!=', 'offboarded')->orderBy('name')->get();
        $this->audit('employee.exported', ['count' => $rows->count()]);

        return response()->streamDownload(function () use ($rows, $company, $cell) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('Name'), __('E-Mail'), __('Funktion'), __('Telefon'), __('Abteilung'), __('Status'), __('Adresse')], ';', '"', '');
            foreach ($rows as $e) {
                fputcsv($out, [...array_map($cell, [$e->name, $e->email, $e->job_title, $e->phone, $e->department]), $e->status,
                    $e->profile ? url($company->slug.'/'.$e->profile->slug) : ''], ';', '"', '');
            }
            fclose($out);
        }, $company->slug.'-team.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** The administrator's own page. */
    public function self(Request $request)
    {
        $company = $this->company();
        $user = $request->user();
        $employee = Employee::where(['organization_id' => $company->id, 'email' => Str::lower($user->email)])->first();
        if (! $employee || $employee->status === 'offboarded') {
            $employee = $this->onboarding->add($company, ['name' => $user->name, 'email' => $user->email]);
        }
        $this->onboarding->activate($employee, $user);

        return redirect('/my-page')->with('status', __('Deine Seite ist angelegt.'));
    }

    public function edit(Employee $employee)
    {
        return view('company.employee', [
            'company' => $this->company(),
            'settings' => $this->org()->companySettings(),
            'employee' => $this->employee($employee),
        ]);
    }

    public function update(Request $request, Employee $employee)
    {
        $this->employee($employee);
        $data = $request->validate($this->rules());
        $this->profiles->ensureAllowed($data);
        $phoneChanged = ($data['phone'] ?? null) !== $employee->phone;
        $employee->update($data + ['link_ids' => $this->linkIds($request), 'listed' => $request->boolean('listed')]);
        if ($employee->status !== 'requested') {
            $blocks = [Onboarding::HEADER => ['header', ['name' => $employee->name, 'description' => $employee->job_title ?? '']]];
            if ($phoneChanged) {
                $blocks[Onboarding::CONTACT] = ['contact', ['phone' => app(Components::class)->clean(['type' => 'contact', 'config' => ['phone' => $employee->phone]])['config']['phone']]];
            }
            $this->onboarding->updatePage($employee, $blocks, $request->user()->id);
        }
        $this->audit('employee.updated', ['id' => $employee->id]);

        return redirect('/company/team')->with('status', __('Gespeichert.'));
    }

    public function invite(Request $request, Employee $employee)
    {
        abort_unless($this->employee($employee)->status === 'invited', 422);
        $link = $this->onboarding->invite($employee, $request->user(), $request->boolean('send'));

        return $link
            ? back()->with('status', __('Neuer Einladungslink erstellt, der alte ist ungültig.'))->with('invite_links', [[$employee->name, $employee->email, $link]])
            : $this->ok('Einladung versendet.');
    }

    public function approve(Employee $employee)
    {
        abort_unless($this->employee($employee)->status === 'requested' && $employee->user, 422);
        $this->onboarding->approve($employee);
        $this->audit('employee.approved', ['id' => $employee->id]);

        return $this->ok('Freigeschaltet.');
    }

    public function destroy(Employee $employee)
    {
        $this->employee($employee);
        $id = $employee->id;
        // A declined request leaves no trace.
        $employee->status === 'requested' ? $employee->delete() : $this->onboarding->offboard($employee);
        $this->audit('employee.removed', ['id' => $id]);

        return redirect('/company/team')->with('status', __('Entfernt. Die persönliche Seite ist offline.'));
    }

    public function joinLink()
    {
        $this->company()->forceFill(['join_code' => Str::random(32)])->save();
        $this->audit('company.join_link');

        return $this->ok('Neuer Beitrittslink erstellt.')->with('tab', 'link');
    }

    public function disableJoinLink()
    {
        $this->company()->forceFill(['join_code' => null])->save();

        return $this->ok('Beitrittslink deaktiviert.')->with('tab', 'link');
    }
}

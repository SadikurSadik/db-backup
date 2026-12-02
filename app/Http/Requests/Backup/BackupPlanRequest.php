<?php

namespace App\Http\Requests\Backup;

use App\Enums\BackupFormat;
use App\Models\BackupDestination;
use App\Models\DatabaseServer;
use App\Rules\ValidCronExpression;
use App\Services\Backup\DumpTool;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BackupPlanRequest extends FormRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'excluded_tables' => $this->tableList('excluded_tables'),
            'excluded_table_data' => $this->tableList('excluded_table_data'),
            'folder' => filled($this->input('folder')) ? trim((string) $this->input('folder'), ' /') : null,
            'schedule' => preg_replace('/\s+/', ' ', trim((string) $this->input('schedule'))),
            'single_transaction' => $this->boolean('single_transaction'),
            'include_routines' => $this->boolean('include_routines'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * Turn a textarea of table names (one per line or comma separated) into a list.
     *
     * @return array<int, mixed>
     */
    protected function tableList(string $key): array
    {
        $tables = $this->input($key);

        if (is_string($tables)) {
            return Str::of($tables)
                ->explode("\n")
                ->flatMap(fn (string $line): array => explode(',', $line))
                ->map(fn (string $table): string => trim($table))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        return is_array($tables) ? $tables : [];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'database_server_id' => ['required', 'integer', Rule::exists(DatabaseServer::class, 'id')],
            'backup_destination_id' => ['required', 'integer', Rule::exists(BackupDestination::class, 'id')],
            'database_name' => ['required', 'string', 'max:64'],
            'folder' => ['nullable', 'string', 'max:200', 'regex:/^(?!.*\.\.)[A-Za-z0-9._\-\/]+$/'],
            'format' => ['required', Rule::enum(BackupFormat::class)],
            'schedule' => ['required', 'string', 'max:100', new ValidCronExpression],
            'keep_last' => ['required', 'integer', 'between:1,1000'],
            'single_transaction' => ['boolean'],
            'include_routines' => ['boolean'],
            'excluded_tables' => ['array', 'max:200'],
            'excluded_tables.*' => ['string', 'max:64', 'regex:/^[A-Za-z0-9_$]+$/'],
            'excluded_table_data' => ['array', 'max:200'],
            'excluded_table_data.*' => ['string', 'max:64', 'regex:/^[A-Za-z0-9_$]+$/'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $dataOnlyTables = $this->input('excluded_table_data', []);

                if ($dataOnlyTables === [] || $validator->errors()->has('excluded_table_data*')) {
                    return;
                }

                $alsoSkipped = array_intersect($dataOnlyTables, $this->input('excluded_tables', []));

                if ($alsoSkipped !== []) {
                    $validator->errors()->add('excluded_table_data', sprintf(
                        '%s %s already skipped completely. List each table in only one box.',
                        implode(', ', $alsoSkipped),
                        count($alsoSkipped) === 1 ? 'is' : 'are',
                    ));

                    return;
                }

                if (! app(DumpTool::class)->supportsIgnoreTableData()) {
                    $validator->errors()->add('excluded_table_data', 'The mysqldump on this server can’t skip only the data of a table (it needs MariaDB’s dump tool). Leave this empty or move the tables to “Tables to skip”.');
                }
            },
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'database_server_id.required' => 'Choose the database server to back up.',
            'backup_destination_id.required' => 'Choose where the backups are stored.',
            'database_name.required' => 'Choose the database to back up.',
            'keep_last.between' => 'Keep between 1 and 1000 backups.',
            'folder.regex' => 'The folder may contain letters, numbers, dots, hyphens, underscores and slashes.',
            'excluded_tables.*.regex' => 'Table names may only contain letters, numbers, underscores and $.',
            'excluded_table_data.*.regex' => 'Table names may only contain letters, numbers, underscores and $.',
        ];
    }
}

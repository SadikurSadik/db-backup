export type BackupRunStatus = 'queued' | 'running' | 'succeeded' | 'failed';

export type BackupRun = {
    id: number;
    status: BackupRunStatus;
    status_label: string;
    trigger: 'scheduled' | 'manual';
    file_name: string | null;
    file_path: string | null;
    file_size: number | null;
    checksum: string | null;
    started_at: string | null;
    finished_at: string | null;
    created_at: string | null;
    duration_seconds: number | null;
    error: string | null;
    pruned_at: string | null;
    is_downloadable: boolean;
    plan?: { id: number; name: string };
};

export type BackupPlan = {
    id: number;
    name: string;
    database_server_id: number;
    backup_destination_id: number;
    database_name: string;
    folder: string | null;
    format: string;
    format_label: string;
    schedule: string;
    schedule_description: string;
    next_run_at: string | null;
    keep_last: number;
    single_transaction: boolean;
    include_routines: boolean;
    excluded_tables: string[];
    excluded_table_data: string[];
    is_active: boolean;
    storage_directory?: string;
    database_server?: { id: number; name: string; host: string };
    backup_destination?: { id: number; name: string; bucket: string };
    latest_run?: BackupRun | null;
    stored_backups_count?: number;
    stored_backups_size?: number;
};

export type DatabaseServer = {
    id: number;
    name: string;
    driver: string;
    driver_label: string;
    host: string;
    port: number;
    username: string;
    backup_plans_count?: number;
};

export type BackupDestination = {
    id: number;
    name: string;
    endpoint: string;
    region: string;
    bucket: string;
    path_prefix: string | null;
    use_path_style_endpoint: boolean;
    access_key_hint: string;
    backup_plans_count?: number;
};

export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
};

export type Option = { value: string; label: string; description?: string };

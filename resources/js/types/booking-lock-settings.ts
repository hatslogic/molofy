export type BookingLockSettingPayload = {
    lock_days_before: number;
    lock_time: string;
    timezone: string;
    updated_by_name: string | null;
    updated_at: string | null;
};

export type BookingLockSettingsPageProps = {
    setting: BookingLockSettingPayload;
};

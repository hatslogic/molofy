export type UserListItem = {
    id: number;
    first_name: string;
    last_name: string;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    roles: string[];
    created_date: string | null;
};

export type UserFormData = Omit<UserListItem, 'name' | 'created_date'>;

export type UserPaginator = {
    data: UserListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type UserIndexPageProps = {
    users?: UserPaginator;
};

export type ProfileEditPageProps = {
    profile: Pick<UserListItem, 'first_name' | 'last_name' | 'email' | 'phone'>;
    mustVerifyEmail: boolean;
};

export type UserEditPageProps = {
    user: UserFormData;
};

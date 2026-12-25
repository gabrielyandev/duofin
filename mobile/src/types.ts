export interface UserDto {
  id: number;
  name: string;
  first_name: string;
  email: string;
  initials: string;
  avatar_url: string | null;
  current_workspace_id: number | null;
}

export interface WorkspaceMemberDto {
  id: number;
  name: string;
  email: string;
  initials: string;
  avatar_url: string | null;
  role: 'owner' | 'partner' | string;
  is_me: boolean;
}

export interface WorkspaceDto {
  id: number;
  name: string;
  mode: 'solo' | 'couple';
  is_solo: boolean;
  max_members: number;
  invite_code: string;
  members: WorkspaceMemberDto[];
  is_owner: boolean;
}

export interface AccountDto {
  id: number;
  name: string;
  initial_balance: number;
  current_balance: number;
  formatted_current_balance: string;
  color: string;
}

export interface CategoryDto {
  id: number;
  name: string;
  type: 'expense' | 'income';
  color: string;
  icon: string;
}

export interface TransactionDto {
  id: number;
  description: string;
  display_description: string;
  amount: number;
  formatted_amount: string;
  due_date: string;
  due_date_formatted: string;
  paid_at: string | null;
  type: 'expense' | 'income';
  payment_method: 'pix' | 'credit_card' | 'debit' | 'cash' | string;
  status: 'paid' | 'pending';
  is_paid: boolean;
  is_installment: boolean;
  installment_number: number | null;
  total_installments: number | null;
  is_recurring: boolean;
  recurring_transaction_id: number | null;
  category_id: number;
  account_id: number;
  category: CategoryDto | null;
  account: { id: number; name: string; color: string } | null;
  user: { id: number; name: string; initials: string; avatar_url: string | null } | null;
}

export interface RecurringDto {
  id: number;
  description: string;
  amount: number;
  formatted_amount: string;
  monthly_equivalent: number;
  type: 'expense' | 'income';
  payment_method: string;
  frequency: 'monthly' | 'weekly' | 'yearly';
  frequency_label: string;
  day_of_month: number | null;
  start_date: string;
  end_date: string | null;
  next_run_date: string;
  next_run_formatted: string;
  auto_mark_paid: boolean;
  is_active: boolean;
  category_id: number;
  account_id: number;
  category: CategoryDto | null;
  account: { id: number; name: string; color: string } | null;
}

export interface NotificationDto {
  id: number;
  type: string;
  title: string;
  body: string;
  url: string;
  read: boolean;
  time_ago: string;
}

export interface DashboardPayload {
  year: number;
  month: number;
  workspace: WorkspaceDto;
  metrics: {
    month_label: string;
    account_balance?: number;
    total_account_balance?: number;
    formatted_account_balance: string;
    month_income_paid: number;
    formatted_month_income_paid: string;
    month_expenses: number;
    formatted_month_expenses: string;
    month_expenses_paid: number;
    formatted_month_expenses_paid: string;
    month_expenses_pending: number;
    formatted_month_expenses_pending: string;
    month_net_balance: number;
    formatted_month_net_balance: string;
    spending_by_category?: Array<{
      id?: number | string | null;
      name: string;
      color: string;
      icon: string;
      total: number;
      formatted_total: string;
      percentage: number;
    }>;
    category_expenses?: Array<{
      id?: number | string | null;
      name: string;
      color: string;
      icon: string;
      total: number;
      formatted_total: string;
      percentage: number;
    }>;
    spending_by_member?: Array<{
      id?: number;
      user_id?: number;
      name: string;
      initials: string;
      avatar_url: string | null;
      role: string;
      total: number;
      formatted_total: string;
      percentage: number;
    }>;
    upcoming_bills?: TransactionDto[];
  };
  recurring_summary: {
    active_count: number;
    monthly_expenses: number;
    monthly_income: number;
    formatted_monthly_expenses: string;
    formatted_monthly_income: string;
    items: RecurringDto[];
  };
  accounts: AccountDto[];
  categories: CategoryDto[];
  unread_notifications: number;
}

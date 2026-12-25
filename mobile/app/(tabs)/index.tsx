import * as Haptics from 'expo-haptics';
import { useRouter } from 'expo-router';
import {
  ArrowDownLeft,
  ArrowUpRight,
  Bell,
  Check,
  ChevronLeft,
  ChevronRight,
  Eye,
  EyeOff,
  Repeat,
  Scale,
} from 'lucide-react-native';
import React, { useCallback, useEffect, useState } from 'react';
import {
  Alert,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { apiRequest, MONTH_NAMES_PT } from '../../src/api/client';
import { BrandMark } from '../../src/components/BrandMark';
import { CategoryDonut } from '../../src/components/CategoryDonut';
import { Skeleton } from '../../src/components/Skeleton';
import { UserAvatar } from '../../src/components/UserAvatar';
import { useAuth } from '../../src/context/AuthContext';
import { colors, radii, shadows } from '../../src/theme';
import { DashboardPayload } from '../../src/types';

export default function DashboardScreen() {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const {
    user,
    workspace,
    privacyMode,
    togglePrivacy,
    unreadNotifications,
    setAccounts,
    setCategories,
    setUnreadNotifications,
    refreshVersion,
    bumpRefresh,
  } = useAuth();

  const now = new Date();
  const [year, setYear] = useState(now.getFullYear());
  const [month, setMonth] = useState(now.getMonth() + 1);
  const [data, setData] = useState<DashboardPayload | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [loadError, setLoadError] = useState<string | null>(null);

  const loadDashboard = useCallback(
    async (isPull = false) => {
      if (isPull) {
        setRefreshing(true);
      } else if (!data) {
        setLoading(true);
      }

      try {
        setLoadError(null);
        const res = await apiRequest<DashboardPayload>(
          `/dashboard?year=${year}&month=${month}`
        );
        setData(res);
        setAccounts(Array.isArray(res?.accounts) ? res.accounts : []);
        setCategories(Array.isArray(res?.categories) ? res.categories : []);
        setUnreadNotifications(res?.unread_notifications ?? 0);
      } catch (err) {
        const msg = err instanceof Error ? err.message : 'Tente novamente.';
        setLoadError(msg);
        if (isPull) {
          Alert.alert('Erro ao atualizar', msg);
        }
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [year, month, setAccounts, setCategories, setUnreadNotifications]
  );

  useEffect(() => {
    void loadDashboard(false);
  }, [loadDashboard, refreshVersion]);

  const changeMonth = (delta: number) => {
    void Haptics.selectionAsync();
    const next = new Date(year, month - 1 + delta, 1);
    setYear(next.getFullYear());
    setMonth(next.getMonth() + 1);
  };

  const handleQuickPay = async (txId: number) => {
    try {
      await apiRequest(`/transactions/${txId}/status`, { method: 'PATCH' });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      bumpRefresh();
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Não foi possível quitar a conta.');
    }
  };

  const isSolo = (data?.workspace ?? workspace)?.is_solo ?? false;
  const hide = (val: string) => (privacyMode ? 'R$ •••••' : val);

  const dashboardAccounts = Array.isArray(data?.accounts) ? data.accounts : [];
  const spendingByCategory = Array.isArray(data?.metrics?.spending_by_category)
    ? data.metrics.spending_by_category
    : Array.isArray(data?.metrics?.category_expenses)
      ? data.metrics.category_expenses
      : [];
  const spendingByMember = Array.isArray(data?.metrics?.spending_by_member)
    ? data.metrics.spending_by_member
    : [];
  const upcomingBills = Array.isArray(data?.metrics?.upcoming_bills)
    ? data.metrics.upcoming_bills
    : [];
  const recurringItems = Array.isArray(data?.recurring_summary?.items)
    ? data.recurring_summary.items
    : [];

  return (
    <View style={styles.root}>
      {/* Top Header */}
      <View style={[styles.topBar, { paddingTop: Math.max(12, insets.top + 8) }]}>
        <View style={styles.brandGroup}>
          <BrandMark size="sm" />
          <View>
            <Text style={styles.brandName}>DuoFin</Text>
            <Text style={styles.workspaceTag} numberOfLines={1}>
              {(data?.workspace ?? workspace)?.name ?? 'Meu Espaço'}
            </Text>
          </View>
        </View>

        <View style={styles.topActions}>
          <Pressable onPress={() => void togglePrivacy()} style={styles.iconBtn} hitSlop={6}>
            {privacyMode ? (
              <EyeOff size={20} color={colors.cobalt} />
            ) : (
              <Eye size={20} color={colors.textSecondary} />
            )}
          </Pressable>

          <Pressable
            onPress={() => router.push('/notifications')}
            style={styles.iconBtn}
            hitSlop={6}
          >
            <Bell size={20} color={colors.textSecondary} />
            {unreadNotifications > 0 && (
              <View style={styles.badge}>
                <Text style={styles.badgeText}>
                  {unreadNotifications > 9 ? '9+' : unreadNotifications}
                </Text>
              </View>
            )}
          </Pressable>

          <Pressable onPress={() => router.push('/profile')} hitSlop={6}>
            <UserAvatar
              avatarUrl={user?.avatar_url}
              initials={user?.initials ?? 'DF'}
              size={36}
              tone="dark"
            />
          </Pressable>
        </View>
      </View>

      <ScrollView
        contentContainerStyle={[styles.scrollContent, { paddingBottom: insets.bottom + 112 }]}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => void loadDashboard(true)}
            tintColor={colors.cobalt}
            colors={[colors.cobalt]}
          />
        }
      >
        {/* Greeting + Month Stepper */}
        <View style={styles.greetingRow}>
          <View>
            <Text style={styles.eyebrow}>Visão geral</Text>
            <Text style={styles.greeting}>Olá, {user?.first_name ?? 'bem-vindo'}</Text>
          </View>

          <View style={styles.monthPill}>
            <Pressable onPress={() => changeMonth(-1)} style={styles.monthArrow} hitSlop={6}>
              <ChevronLeft size={16} color={colors.textSecondary} />
            </Pressable>
            <Text style={styles.monthLabel}>
              {MONTH_NAMES_PT[month - 1]?.slice(0, 3)} {year}
            </Text>
            <Pressable onPress={() => changeMonth(1)} style={styles.monthArrow} hitSlop={6}>
              <ChevronRight size={16} color={colors.textSecondary} />
            </Pressable>
          </View>
        </View>

        {loading && !data ? (
          <View style={{ gap: 14 }}>
            <View style={styles.card}>
              <Skeleton width="35%" height={12} />
              <Skeleton width="65%" height={34} style={{ marginTop: 10 }} />
              <View style={{ flexDirection: 'row', gap: 10, marginTop: 18 }}>
                <Skeleton width="48%" height={66} borderRadius={14} />
                <Skeleton width="48%" height={66} borderRadius={14} />
              </View>
            </View>
            <View style={styles.card}>
              <Skeleton width="45%" height={16} />
              <Skeleton width="100%" height={140} borderRadius={16} style={{ marginTop: 14 }} />
            </View>
          </View>
        ) : !data ? (
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Não foi possível carregar o resumo</Text>
            <Text style={[styles.sectionSub, { marginTop: 6 }]}>
              {loadError || 'Verifique sua conexão e tente novamente.'}
            </Text>
            <Pressable
              onPress={() => void loadDashboard(false)}
              style={[styles.payBtn, { alignSelf: 'flex-start', marginTop: 14, backgroundColor: colors.cobalt, paddingHorizontal: 14, paddingVertical: 9 }]}
            >
              <Text style={styles.payBtnText}>Tentar novamente</Text>
            </Pressable>
          </View>
        ) : (
            <>
              {/* Hero Balance Card */}
              <View style={styles.card}>
                <View style={styles.rowBetween}>
                  <Text style={styles.cardMutedLabel}>Saldo geral</Text>
                  <Pressable onPress={() => router.push('/(tabs)/accounts')}>
                    <Text style={styles.linkText}>Contas ›</Text>
                  </Pressable>
                </View>

                <Text style={styles.heroBalance}>
                  {hide(data.metrics?.formatted_account_balance ?? 'R$ 0,00')}
                </Text>
                <Text style={styles.heroSub}>
                  Consolidado em {dashboardAccounts.length}{' '}
                  {dashboardAccounts.length === 1 ? 'conta' : 'contas'}
                </Text>

                <View style={styles.kpiGrid}>
                  <View style={styles.kpiTile}>
                    <View style={styles.kpiHead}>
                      <ArrowUpRight size={14} color={colors.mint} />
                      <Text style={styles.kpiLabel}>Receitas</Text>
                    </View>
                    <Text style={[styles.kpiValue, { color: colors.mint }]} numberOfLines={1}>
                      {hide(data.metrics?.formatted_month_income_paid ?? 'R$ 0,00')}
                    </Text>
                  </View>

                  <View style={styles.kpiTile}>
                    <View style={styles.kpiHead}>
                      <ArrowDownLeft size={14} color={colors.coral} />
                      <Text style={styles.kpiLabel}>Despesas</Text>
                    </View>
                    <Text style={[styles.kpiValue, { color: colors.coral }]} numberOfLines={1}>
                      {hide(data.metrics?.formatted_month_expenses ?? 'R$ 0,00')}
                    </Text>
                  </View>
                </View>

                <View style={styles.netRow}>
                  <View style={styles.kpiHead}>
                    <Scale size={14} color={colors.textMuted} />
                    <Text style={styles.kpiLabel}>Balanço previsto</Text>
                  </View>
                  <Text
                    style={[
                      styles.netValue,
                      {
                        color:
                          (data.metrics?.month_net_balance ?? 0) >= 0 ? colors.text : colors.coral,
                      },
                    ]}
                  >
                    {hide(data.metrics?.formatted_month_net_balance ?? 'R$ 0,00')}
                  </Text>
                </View>
              </View>

              {/* Category Breakdown Donut */}
              <View style={styles.card}>
                <View style={styles.rowBetween}>
                  <View>
                    <Text style={styles.sectionTitle}>Despesas por categoria</Text>
                    <Text style={styles.sectionSub}>{data.metrics?.month_label ?? ''}</Text>
                  </View>
                  <Pressable onPress={() => router.push('/(tabs)/categories')}>
                    <Text style={styles.linkText}>Categorias ›</Text>
                  </Pressable>
                </View>

                {spendingByCategory.length > 0 ? (
                  <View style={styles.donutBlock}>
                    <CategoryDonut
                      segments={spendingByCategory}
                      centerLabel="Total"
                      centerValue={data.metrics?.formatted_month_expenses ?? 'R$ 0,00'}
                      privacyMode={privacyMode}
                    />
                    <View style={styles.legendList}>
                      {spendingByCategory.slice(0, 5).map((cat, idx) => (
                        <View key={`${cat.name}-${idx}`} style={styles.legendRow}>
                          <View style={[styles.legendSwatch, { backgroundColor: cat.color || colors.cobalt }]} />
                          <Text style={styles.legendName} numberOfLines={1}>
                            {cat.name}
                          </Text>
                          <Text style={styles.legendPct}>{cat.percentage}%</Text>
                        </View>
                      ))}
                    </View>
                  </View>
                ) : (
                  <Text style={styles.emptyText}>Nenhuma despesa lançada neste mês.</Text>
                )}
              </View>

              {/* Solo: Compromissos Fixos | Couple: Equilíbrio do Casal */}
              {isSolo ? (
                <View style={styles.card}>
                  <View style={styles.rowBetween}>
                    <View>
                      <Text style={styles.sectionTitle}>Compromissos fixos</Text>
                      <Text style={styles.sectionSub}>Assinaturas e contas recorrentes</Text>
                    </View>
                    <Pressable onPress={() => router.push('/recurring')}>
                      <Text style={styles.linkText}>Gerenciar ›</Text>
                    </Pressable>
                  </View>

                  <View style={styles.kpiGrid}>
                    <View style={styles.kpiTile}>
                      <Text style={styles.kpiLabel}>Fixos / mês</Text>
                      <Text style={[styles.kpiValue, { color: colors.coral }]}>
                        {hide(data.recurring_summary?.formatted_monthly_expenses ?? 'R$ 0,00')}
                      </Text>
                    </View>
                    <View style={styles.kpiTile}>
                      <Text style={styles.kpiLabel}>Regras ativas</Text>
                      <Text style={styles.kpiValue}>{data.recurring_summary?.active_count ?? 0}</Text>
                    </View>
                  </View>

                  {recurringItems.slice(0, 3).map((rec) => (
                    <View key={rec.id} style={styles.listRow}>
                      <View style={{ flex: 1 }}>
                        <Text style={styles.rowTitle} numberOfLines={1}>
                          {rec.description}
                        </Text>
                        <Text style={styles.rowSub}>
                          {rec.frequency_label} · Próx. {rec.next_run_formatted}
                        </Text>
                      </View>
                      <Text style={styles.rowAmount}>{hide(rec.formatted_amount)}</Text>
                    </View>
                  ))}
                </View>
              ) : (
                <View style={styles.card}>
                  <View style={styles.rowBetween}>
                    <View>
                      <Text style={styles.sectionTitle}>Equilíbrio do casal</Text>
                      <Text style={styles.sectionSub}>Despesas lançadas por cada membro</Text>
                    </View>
                    <Pressable onPress={() => router.push('/(tabs)/workspace')}>
                      <Text style={styles.linkText}>Detalhes ›</Text>
                    </Pressable>
                  </View>

                  <View style={{ gap: 10, marginTop: 12 }}>
                    {spendingByMember.map((member, idx) => (
                      <View key={member.id ?? member.user_id ?? idx} style={styles.memberRow}>
                        <UserAvatar
                          avatarUrl={member.avatar_url}
                          initials={member.initials}
                          size={38}
                          tone={idx === 0 ? 'cobalt' : 'teal'}
                        />
                        <View style={{ flex: 1 }}>
                          <Text style={styles.rowTitle} numberOfLines={1}>
                            {member.name}
                          </Text>
                          <Text style={styles.rowSub}>
                            {member.role === 'owner' ? 'Proprietário' : 'Parceiro(a)'}
                          </Text>
                        </View>
                        <View style={{ alignItems: 'flex-end' }}>
                          <Text style={styles.rowAmount}>{hide(member.formatted_total)}</Text>
                          <Text
                            style={[
                              styles.memberPct,
                              { color: idx === 0 ? colors.cobalt : colors.teal },
                            ]}
                          >
                            {member.percentage}%
                          </Text>
                        </View>
                      </View>
                    ))}
                  </View>

                  <Pressable
                    onPress={() => router.push('/recurring')}
                    style={styles.recurringBar}
                  >
                    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                      <Repeat size={15} color={colors.cobalt} />
                      <Text style={styles.recurringBarText}>
                        {data.recurring_summary?.active_count ?? 0} recorrentes ·{' '}
                        {hide(data.recurring_summary?.formatted_monthly_expenses ?? 'R$ 0,00')}/mês
                      </Text>
                    </View>
                    <Text style={styles.linkText}>Ver ›</Text>
                  </Pressable>
                </View>
              )}

              {/* Upcoming Bills (Next 7 days) */}
              <View style={styles.card}>
                <View style={styles.rowBetween}>
                  <View>
                    <Text style={styles.sectionTitle}>Contas a pagar</Text>
                    <Text style={styles.sectionSub}>Vencimentos nos próximos 7 dias</Text>
                  </View>
                  <View style={styles.countPill}>
                    <Text style={styles.countPillText}>
                      {upcomingBills.length} pend.
                    </Text>
                  </View>
                </View>

                {upcomingBills.length > 0 ? (
                  <View style={{ marginTop: 10 }}>
                    {upcomingBills.map((bill) => (
                      <View key={bill.id} style={styles.listRow}>
                        <View style={{ flex: 1, paddingRight: 10 }}>
                          <Text style={styles.rowTitle} numberOfLines={1}>
                            {bill.display_description}
                          </Text>
                          <Text style={styles.rowSub}>
                            Vence {bill.due_date_formatted} · {bill.category?.name ?? 'Geral'}
                          </Text>
                        </View>

                        <View style={{ alignItems: 'flex-end', gap: 6 }}>
                          <Text style={[styles.rowAmount, { color: colors.coral }]}>
                            {hide(bill.formatted_amount)}
                          </Text>
                          <Pressable
                            onPress={() => void handleQuickPay(bill.id)}
                            style={styles.payBtn}
                          >
                            <Check size={13} color="#FFFFFF" strokeWidth={2.6} />
                            <Text style={styles.payBtnText}>Pagar</Text>
                          </Pressable>
                        </View>
                      </View>
                    ))}
                  </View>
                ) : (
                  <Text style={styles.emptyText}>Tudo em dia nos próximos 7 dias.</Text>
                )}
              </View>
            </>
        )}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.canvas },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingBottom: 12,
    backgroundColor: colors.canvas,
  },
  brandGroup: { flexDirection: 'row', alignItems: 'center', gap: 10, flex: 1 },
  brandName: { fontSize: 17, fontWeight: '800', color: colors.text },
  workspaceTag: { fontSize: 11, fontWeight: '600', color: colors.textMuted, maxWidth: 160 },
  topActions: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  iconBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: colors.white,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: colors.border,
  },
  badge: {
    position: 'absolute',
    top: 4,
    right: 4,
    minWidth: 16,
    height: 16,
    borderRadius: 8,
    backgroundColor: colors.coral,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
  },
  badgeText: { fontSize: 9, fontWeight: '800', color: colors.white },
  scrollContent: { paddingHorizontal: 16, gap: 14 },
  greetingRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
    marginTop: 4,
  },
  eyebrow: { fontSize: 12, fontWeight: '600', color: colors.textMuted },
  greeting: { fontSize: 24, fontWeight: '800', color: colors.text, letterSpacing: -0.4 },
  monthPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.white,
    borderRadius: radii.pill,
    borderWidth: 1,
    borderColor: colors.border,
    paddingHorizontal: 6,
    height: 40,
  },
  monthArrow: { width: 30, height: 30, alignItems: 'center', justifyContent: 'center' },
  monthLabel: { fontSize: 12, fontWeight: '800', color: colors.text, paddingHorizontal: 4 },
  card: {
    backgroundColor: colors.card,
    borderRadius: radii.lg,
    padding: 18,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  rowBetween: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  cardMutedLabel: { fontSize: 12, fontWeight: '700', color: colors.textMuted },
  linkText: { fontSize: 12, fontWeight: '800', color: colors.cobalt },
  heroBalance: {
    fontSize: 30,
    fontWeight: '800',
    color: colors.text,
    letterSpacing: -0.6,
    marginTop: 6,
    fontVariant: ['tabular-nums'],
  },
  heroSub: { fontSize: 12, color: colors.textMuted, marginTop: 2 },
  kpiGrid: { flexDirection: 'row', gap: 10, marginTop: 14 },
  kpiTile: {
    flex: 1,
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    padding: 12,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 4,
  },
  kpiHead: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  kpiLabel: { fontSize: 11, fontWeight: '700', color: colors.textMuted },
  kpiValue: {
    fontSize: 16,
    fontWeight: '800',
    color: colors.text,
    fontVariant: ['tabular-nums'],
  },
  netRow: {
    marginTop: 12,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: colors.border,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  netValue: { fontSize: 15, fontWeight: '800', fontVariant: ['tabular-nums'] },
  sectionTitle: { fontSize: 15, fontWeight: '800', color: colors.text },
  sectionSub: { fontSize: 11, color: colors.textMuted, marginTop: 2 },
  donutBlock: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 16,
    marginTop: 16,
  },
  legendList: { flex: 1, gap: 9 },
  legendRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  legendSwatch: { width: 10, height: 10, borderRadius: 3 },
  legendName: { flex: 1, fontSize: 12, fontWeight: '700', color: colors.textSecondary },
  legendPct: { fontSize: 12, fontWeight: '800', color: colors.text, fontVariant: ['tabular-nums'] },
  emptyText: {
    fontSize: 12,
    color: colors.textLight,
    textAlign: 'center',
    paddingVertical: 18,
  },
  listRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 12,
    borderTopWidth: 1,
    borderTopColor: colors.border,
  },
  rowTitle: { fontSize: 14, fontWeight: '700', color: colors.text },
  rowSub: { fontSize: 11, color: colors.textMuted, marginTop: 2 },
  rowAmount: { fontSize: 14, fontWeight: '800', color: colors.text, fontVariant: ['tabular-nums'] },
  memberRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    padding: 12,
    borderWidth: 1,
    borderColor: colors.border,
  },
  memberPct: { fontSize: 12, fontWeight: '800', marginTop: 2 },
  recurringBar: {
    marginTop: 14,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: colors.border,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  recurringBarText: { fontSize: 12, fontWeight: '700', color: colors.textSecondary },
  countPill: {
    backgroundColor: colors.amberSoft,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: radii.pill,
  },
  countPillText: { fontSize: 11, fontWeight: '800', color: colors.amber },
  payBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: colors.mint,
    paddingHorizontal: 11,
    paddingVertical: 6,
    borderRadius: 10,
  },
  payBtnText: { fontSize: 11, fontWeight: '800', color: colors.white },
});

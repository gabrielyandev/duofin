import * as Haptics from 'expo-haptics';
import { useRouter } from 'expo-router';
import {
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Clock,
  Repeat,
  Search,
  Trash2,
} from 'lucide-react-native';
import React, { useCallback, useEffect, useState } from 'react';
import {
  Alert,
  FlatList,
  Pressable,
  RefreshControl,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { apiRequest, MONTH_NAMES_PT, PAYMENT_METHOD_LABELS } from '../../src/api/client';
import { Skeleton } from '../../src/components/Skeleton';
import { useAuth } from '../../src/context/AuthContext';
import { colors, radii, shadows } from '../../src/theme';
import { TransactionDto } from '../../src/types';

interface StatementResponse {
  year: number;
  month: number;
  summary: {
    count: number;
    formatted_income: string;
    formatted_expense: string;
    formatted_balance: string;
  };
  data: TransactionDto[];
}

export default function TransactionsScreen() {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const { privacyMode, workspace, refreshVersion, bumpRefresh } = useAuth();

  const now = new Date();
  const [year, setYear] = useState(now.getFullYear());
  const [month, setMonth] = useState(now.getMonth() + 1);
  const [statusFilter, setStatusFilter] = useState<'all' | 'paid' | 'pending'>('all');
  const [search, setSearch] = useState('');
  const [statement, setStatement] = useState<StatementResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadStatement = useCallback(
    async (isPull = false) => {
      if (isPull) setRefreshing(true);
      else if (!statement) setLoading(true);

      try {
        const params = new URLSearchParams({
          year: String(year),
          month: String(month),
        });
        if (statusFilter !== 'all') params.set('status', statusFilter);
        if (search.trim()) params.set('search', search.trim());

        const res = await apiRequest<StatementResponse>(`/transactions?${params.toString()}`);
        setStatement(res);
      } catch (err) {
        if (isPull) {
          Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao carregar extrato.');
        }
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [year, month, statusFilter, search]
  );

  useEffect(() => {
    void loadStatement(false);
  }, [loadStatement, refreshVersion]);

  const changeMonth = (delta: number) => {
    void Haptics.selectionAsync();
    const next = new Date(year, month - 1 + delta, 1);
    setYear(next.getFullYear());
    setMonth(next.getMonth() + 1);
  };

  const toggleStatus = async (tx: TransactionDto) => {
    try {
      await apiRequest(`/transactions/${tx.id}/status`, { method: 'PATCH' });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      bumpRefresh();
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao atualizar status.');
    }
  };

  const confirmDelete = (tx: TransactionDto) => {
    void Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Medium);

    const buttons: Array<{ text: string; style?: 'cancel' | 'destructive'; onPress?: () => void }> =
      [{ text: 'Cancelar', style: 'cancel' }];

    if (tx.is_installment) {
      buttons.push({
        text: 'Só esta parcela',
        style: 'destructive',
        onPress: () => void removeTx(tx.id, 'single'),
      });
      buttons.push({
        text: 'Todas as parcelas',
        style: 'destructive',
        onPress: () => void removeTx(tx.id, 'all'),
      });
    } else {
      buttons.push({
        text: 'Excluir',
        style: 'destructive',
        onPress: () => void removeTx(tx.id, 'single'),
      });
    }

    Alert.alert('Excluir lançamento', `Deseja remover "${tx.display_description}"?`, buttons);
  };

  const removeTx = async (id: number, scope: 'single' | 'all') => {
    try {
      await apiRequest(`/transactions/${id}?delete_scope=${scope}`, { method: 'DELETE' });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      bumpRefresh();
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao excluir lançamento.');
    }
  };

  const hide = (val: string) => (privacyMode ? 'R$ •••••' : val);

  return (
    <View style={[styles.root, { paddingTop: Math.max(12, insets.top + 8) }]}>
      {/* Header */}
      <View style={styles.header}>
        <View>
          <Text style={styles.eyebrow}>
            {workspace?.is_solo ? 'Extrato pessoal' : 'Extrato compartilhado'}
          </Text>
          <Text style={styles.title}>Lançamentos</Text>
        </View>

        <Pressable onPress={() => router.push('/recurring')} style={styles.recurringBtn}>
          <Repeat size={15} color={colors.cobalt} />
          <Text style={styles.recurringBtnText}>Recorrentes</Text>
        </Pressable>
      </View>

      {/* Month & Search */}
      <View style={styles.controls}>
        <View style={styles.monthBar}>
          <Pressable onPress={() => changeMonth(-1)} style={styles.arrowBtn}>
            <ChevronLeft size={18} color={colors.textSecondary} />
          </Pressable>
          <Text style={styles.monthTitle}>
            {MONTH_NAMES_PT[month - 1]} {year}
          </Text>
          <Pressable onPress={() => changeMonth(1)} style={styles.arrowBtn}>
            <ChevronRight size={18} color={colors.textSecondary} />
          </Pressable>
        </View>

        <View style={styles.searchWrap}>
          <Search size={16} color={colors.textLight} />
          <TextInput
            value={search}
            onChangeText={setSearch}
            placeholder="Buscar descrição..."
            placeholderTextColor={colors.textLight}
            style={styles.searchInput}
            returnKeyType="search"
          />
        </View>

        <View style={styles.filterRow}>
          {(
            [
              { key: 'all', label: 'Todos' },
              { key: 'paid', label: 'Pagos' },
              { key: 'pending', label: 'Pendentes' },
            ] as const
          ).map((f) => (
            <Pressable
              key={f.key}
              onPress={() => {
                void Haptics.selectionAsync();
                setStatusFilter(f.key);
              }}
              style={[styles.filterChip, statusFilter === f.key && styles.filterChipActive]}
            >
              <Text
                style={[styles.filterText, statusFilter === f.key && styles.filterTextActive]}
              >
                {f.label}
              </Text>
            </Pressable>
          ))}
        </View>
      </View>

      {statement && (
        <View style={styles.summaryStrip}>
          <View style={styles.summaryItem}>
            <Text style={styles.summaryLabel}>Entradas</Text>
            <Text style={[styles.summaryVal, { color: colors.mint }]}>
              {hide(statement.summary.formatted_income)}
            </Text>
          </View>
          <View style={styles.summaryDivider} />
          <View style={styles.summaryItem}>
            <Text style={styles.summaryLabel}>Saídas</Text>
            <Text style={[styles.summaryVal, { color: colors.coral }]}>
              {hide(statement.summary.formatted_expense)}
            </Text>
          </View>
        </View>
      )}

      {loading && !statement ? (
        <View style={{ paddingHorizontal: 16, gap: 10 }}>
          {[1, 2, 3, 4].map((i) => (
            <View key={i} style={styles.txCard}>
              <Skeleton width="55%" height={15} />
              <Skeleton width="35%" height={11} style={{ marginTop: 8 }} />
            </View>
          ))}
        </View>
      ) : (
        <FlatList
          data={statement?.data ?? []}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={[
            styles.listContent,
            { paddingBottom: insets.bottom + 114 },
          ]}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadStatement(true)}
              tintColor={colors.cobalt}
              colors={[colors.cobalt]}
            />
          }
          ListEmptyComponent={
            <View style={styles.emptyCard}>
              <Text style={styles.emptyTitle}>Nenhum lançamento encontrado</Text>
              <Text style={styles.emptySub}>Toque no botão + para registrar uma movimentação.</Text>
            </View>
          }
          renderItem={({ item }) => (
            <View style={styles.txCard}>
              <View style={styles.txTopRow}>
                <View style={styles.txMetaLeft}>
                  <Text style={styles.txDate}>{item.due_date_formatted}</Text>
                  {item.category && (
                    <View
                      style={[
                        styles.catBadge,
                        { backgroundColor: `${item.category.color}18` },
                      ]}
                    >
                      <Text style={[styles.catBadgeText, { color: item.category.color }]}>
                        {item.category.name}
                      </Text>
                    </View>
                  )}
                  {item.is_recurring && (
                    <View style={styles.fixedBadge}>
                      <Repeat size={10} color={colors.cobalt} />
                      <Text style={styles.fixedBadgeText}>Fixo</Text>
                    </View>
                  )}
                </View>

                <Pressable
                  onPress={() => void toggleStatus(item)}
                  style={[
                    styles.statusPill,
                    { backgroundColor: item.is_paid ? colors.mintSoft : colors.amberSoft },
                  ]}
                >
                  {item.is_paid ? (
                    <CheckCircle2 size={13} color={colors.mint} />
                  ) : (
                    <Clock size={13} color={colors.amber} />
                  )}
                  <Text
                    style={[
                      styles.statusText,
                      { color: item.is_paid ? colors.mint : colors.amber },
                    ]}
                  >
                    {item.is_paid ? 'Pago' : 'Pendente'}
                  </Text>
                </Pressable>
              </View>

              <View style={styles.txMidRow}>
                <View style={{ flex: 1, paddingRight: 10 }}>
                  <Text style={styles.txDesc}>{item.display_description}</Text>
                  <Text style={styles.txSub}>
                    {item.account?.name ?? 'Conta'} ·{' '}
                    {PAYMENT_METHOD_LABELS[item.payment_method] ?? item.payment_method}
                    {!workspace?.is_solo && item.user ? ` · ${item.user.name.split(' ')[0]}` : ''}
                  </Text>
                </View>

                <View style={{ alignItems: 'flex-end', gap: 6 }}>
                  <Text
                    style={[
                      styles.txAmount,
                      { color: item.type === 'income' ? colors.mint : colors.text },
                    ]}
                  >
                    {item.type === 'income' ? '+' : '-'} {hide(item.formatted_amount)}
                  </Text>
                  <Pressable onPress={() => confirmDelete(item)} hitSlop={8}>
                    <Trash2 size={15} color={colors.textLight} />
                  </Pressable>
                </View>
              </View>
            </View>
          )}
        />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.canvas },
  header: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    marginBottom: 12,
  },
  eyebrow: { fontSize: 12, fontWeight: '600', color: colors.textMuted },
  title: { fontSize: 25, fontWeight: '800', color: colors.text, letterSpacing: -0.4 },
  recurringBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: colors.white,
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: colors.borderStrong,
  },
  recurringBtnText: { fontSize: 12, fontWeight: '800', color: colors.text },
  controls: { paddingHorizontal: 16, gap: 10, marginBottom: 10 },
  monthBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: colors.white,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.border,
    paddingHorizontal: 6,
    height: 44,
  },
  arrowBtn: { width: 38, height: 38, alignItems: 'center', justifyContent: 'center' },
  monthTitle: { fontSize: 14, fontWeight: '800', color: colors.text },
  searchWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: colors.white,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.border,
    paddingHorizontal: 12,
    height: 42,
  },
  searchInput: { flex: 1, fontSize: 14, color: colors.text, fontWeight: '500' },
  filterRow: { flexDirection: 'row', gap: 8 },
  filterChip: {
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: radii.pill,
    backgroundColor: colors.white,
    borderWidth: 1,
    borderColor: colors.borderStrong,
  },
  filterChipActive: { backgroundColor: colors.text, borderColor: colors.text },
  filterText: { fontSize: 12, fontWeight: '700', color: colors.textSecondary },
  filterTextActive: { color: colors.white },
  summaryStrip: {
    marginHorizontal: 16,
    marginBottom: 10,
    backgroundColor: colors.white,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.border,
    flexDirection: 'row',
    padding: 12,
  },
  summaryItem: { flex: 1, alignItems: 'center' },
  summaryDivider: { width: 1, backgroundColor: colors.border },
  summaryLabel: { fontSize: 11, fontWeight: '700', color: colors.textMuted },
  summaryVal: { fontSize: 14, fontWeight: '800', marginTop: 2, fontVariant: ['tabular-nums'] },
  listContent: { paddingHorizontal: 16, gap: 10 },
  txCard: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 15,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 10,
    ...shadows.card,
  },
  txTopRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 },
  txMetaLeft: { flexDirection: 'row', alignItems: 'center', gap: 6, flexWrap: 'wrap', flex: 1 },
  txDate: { fontSize: 12, fontWeight: '800', color: colors.textSecondary, fontVariant: ['tabular-nums'] },
  catBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 8 },
  catBadgeText: { fontSize: 11, fontWeight: '800' },
  fixedBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 3,
    backgroundColor: colors.cobaltSoft,
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: 7,
  },
  fixedBadgeText: { fontSize: 10, fontWeight: '800', color: colors.cobalt },
  statusPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 10,
  },
  statusText: { fontSize: 11, fontWeight: '800' },
  txMidRow: { flexDirection: 'row', alignItems: 'flex-start', justifyContent: 'space-between' },
  txDesc: { fontSize: 15, fontWeight: '800', color: colors.text },
  txSub: { fontSize: 12, color: colors.textMuted, marginTop: 3 },
  txAmount: { fontSize: 15, fontWeight: '800', fontVariant: ['tabular-nums'] },
  emptyCard: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 28,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: colors.border,
  },
  emptyTitle: { fontSize: 15, fontWeight: '800', color: colors.text },
  emptySub: { fontSize: 12, color: colors.textMuted, marginTop: 4, textAlign: 'center' },
});

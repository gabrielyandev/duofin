import * as Haptics from 'expo-haptics';
import { useRouter } from 'expo-router';
import { ArrowLeft, Pause, Play, Plus, Repeat, Trash2 } from 'lucide-react-native';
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
import { apiRequest } from '../src/api/client';
import { useAuth } from '../src/context/AuthContext';
import { colors, radii, shadows } from '../src/theme';
import { RecurringDto } from '../src/types';

export default function RecurringScreen() {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const { privacyMode, setTxModalVisible, refreshVersion, bumpRefresh } = useAuth();

  const [items, setItems] = useState<RecurringDto[]>([]);
  const [summary, setSummary] = useState({
    active_count: 0,
    formatted_monthly_expenses: 'R$ 0,00',
    formatted_monthly_income: 'R$ 0,00',
  });
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const res = await apiRequest<{
        summary?: {
          active_count: number;
          formatted_monthly_expenses: string;
          formatted_monthly_income: string;
        };
        data?: RecurringDto[];
      }>('/recurring');
      setItems(Array.isArray(res?.data) ? res.data : []);
      if (res?.summary) {
        setSummary(res.summary);
      }
    } catch {
      // Keep last known state if offline
    } finally {
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load, refreshVersion]);

  const toggleRule = async (rule: RecurringDto) => {
    try {
      await apiRequest(`/recurring/${rule.id}/toggle`, { method: 'PATCH' });
      await Haptics.selectionAsync();
      bumpRefresh();
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao alterar regra.');
    }
  };

  const deleteRule = (rule: RecurringDto) => {
    Alert.alert(
      'Remover recorrência',
      `Remover "${rule.description}"? Os lançamentos já criados no extrato continuarão salvos.`,
      [
        { text: 'Cancelar', style: 'cancel' },
        {
          text: 'Remover',
          style: 'destructive',
          onPress: async () => {
            try {
              await apiRequest(`/recurring/${rule.id}`, { method: 'DELETE' });
              await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
              bumpRefresh();
            } catch (err) {
              Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao remover regra.');
            }
          },
        },
      ]
    );
  };

  const hide = (val: string) => (privacyMode ? 'R$ •••••' : val);

  return (
    <View style={[styles.root, { paddingTop: Math.max(12, insets.top + 8) }]}>
      <View style={styles.topBar}>
        <Pressable onPress={() => router.back()} style={styles.backBtn}>
          <ArrowLeft size={20} color={colors.text} />
        </Pressable>
        <Text style={styles.title}>Recorrentes</Text>
        <Pressable onPress={() => setTxModalVisible(true)} style={styles.addBtn}>
          <Plus size={18} color="#FFFFFF" />
        </Pressable>
      </View>

      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: insets.bottom + 36 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => void load()} tintColor={colors.cobalt} />
        }
      >
        <View style={styles.kpiRow}>
          <View style={styles.kpiCard}>
            <Text style={styles.kpiLabel}>Despesas fixas / mês</Text>
            <Text style={[styles.kpiVal, { color: colors.coral }]}>
              {hide(summary.formatted_monthly_expenses)}
            </Text>
          </View>
          <View style={styles.kpiCard}>
            <Text style={styles.kpiLabel}>Ativas</Text>
            <Text style={styles.kpiVal}>{summary.active_count}</Text>
          </View>
        </View>

        {items.length === 0 ? (
          <View style={styles.emptyCard}>
            <Repeat size={28} color={colors.cobalt} />
            <Text style={styles.emptyTitle}>Nenhuma recorrência cadastrada</Text>
            <Text style={styles.emptySub}>
              Toque em + e escolha &quot;Recorrente&quot; para cadastrar aluguel, streaming ou salário.
            </Text>
          </View>
        ) : (
          items.map((item) => (
            <View key={item.id} style={[styles.card, !item.is_active && { opacity: 0.6 }]}>
              <View style={styles.cardTop}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.itemTitle}>{item.description}</Text>
                  <Text style={styles.itemSub}>
                    {item.frequency_label} · Próx. {item.next_run_formatted} ·{' '}
                    {item.category?.name ?? 'Geral'}
                  </Text>
                </View>
                <Text
                  style={[
                    styles.itemAmount,
                    { color: item.type === 'income' ? colors.mint : colors.text },
                  ]}
                >
                  {item.type === 'income' ? '+' : '-'} {hide(item.formatted_amount)}
                </Text>
              </View>

              <View style={styles.actionsRow}>
                <Pressable onPress={() => void toggleRule(item)} style={styles.actionPill}>
                  {item.is_active ? (
                    <Pause size={13} color={colors.textSecondary} />
                  ) : (
                    <Play size={13} color={colors.mint} />
                  )}
                  <Text style={styles.actionText}>{item.is_active ? 'Pausar' : 'Retomar'}</Text>
                </Pressable>

                <Pressable onPress={() => deleteRule(item)} style={styles.deleteBtn} hitSlop={8}>
                  <Trash2 size={16} color={colors.coral} />
                </Pressable>
              </View>
            </View>
          ))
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
    marginBottom: 14,
  },
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: colors.white,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: colors.border,
  },
  title: { fontSize: 18, fontWeight: '800', color: colors.text },
  addBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: colors.cobalt,
    alignItems: 'center',
    justifyContent: 'center',
  },
  scroll: { paddingHorizontal: 16, gap: 12 },
  kpiRow: { flexDirection: 'row', gap: 10 },
  kpiCard: {
    flex: 1,
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 16,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  kpiLabel: { fontSize: 11, fontWeight: '700', color: colors.textMuted },
  kpiVal: { fontSize: 19, fontWeight: '800', color: colors.text, marginTop: 6, fontVariant: ['tabular-nums'] },
  card: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 16,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 12,
    ...shadows.card,
  },
  cardTop: { flexDirection: 'row', alignItems: 'flex-start', justifyContent: 'space-between', gap: 10 },
  itemTitle: { fontSize: 15, fontWeight: '800', color: colors.text },
  itemSub: { fontSize: 12, color: colors.textMuted, marginTop: 3 },
  itemAmount: { fontSize: 15, fontWeight: '800', fontVariant: ['tabular-nums'] },
  actionsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: colors.border,
  },
  actionPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: colors.surfaceSubtle,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: colors.borderStrong,
  },
  actionText: { fontSize: 12, fontWeight: '700', color: colors.textSecondary },
  deleteBtn: { padding: 6 },
  emptyCard: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 28,
    alignItems: 'center',
    gap: 8,
    borderWidth: 1,
    borderColor: colors.border,
  },
  emptyTitle: { fontSize: 15, fontWeight: '800', color: colors.text },
  emptySub: { fontSize: 12, color: colors.textMuted, textAlign: 'center' },
});

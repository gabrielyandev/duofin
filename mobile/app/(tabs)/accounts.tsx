import * as Haptics from 'expo-haptics';
import { Landmark, Plus, Trash2, X } from 'lucide-react-native';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { apiRequest, formatBankCurrency } from '../../src/api/client';
import { useAuth } from '../../src/context/AuthContext';
import { colors, radii, shadows } from '../../src/theme';
import { AccountDto } from '../../src/types';

const ACCOUNT_COLORS = ['#2563EB', '#059669', '#7C3AED', '#F97316', '#E11D48', '#0F172A'];

export default function AccountsScreen() {
  const insets = useSafeAreaInsets();
  const { privacyMode, setAccounts: setGlobalAccounts, refreshVersion, bumpRefresh } = useAuth();

  const [accounts, setAccounts] = useState<AccountDto[]>([]);
  const [totalFormatted, setTotalFormatted] = useState('R$ 0,00');
  const [refreshing, setRefreshing] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);
  const [name, setName] = useState('');
  const [balanceDisplay, setBalanceDisplay] = useState('');
  const [balanceNumeric, setBalanceNumeric] = useState('0');
  const [color, setColor] = useState(ACCOUNT_COLORS[0]);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const res = await apiRequest<{
        formatted_total_balance?: string;
        data?: AccountDto[];
      }>('/accounts');
      const list = Array.isArray(res?.data) ? res.data : [];
      setAccounts(list);
      setGlobalAccounts(list);
      setTotalFormatted(res?.formatted_total_balance ?? 'R$ 0,00');
    } catch {
      // Keep last known state if offline
    } finally {
      setRefreshing(false);
    }
  }, [setGlobalAccounts]);

  useEffect(() => {
    void load();
  }, [load, refreshVersion]);

  const handleCreate = async () => {
    if (!name.trim()) {
      Alert.alert('Informe o nome', 'Ex: Nubank, Itaú, Carteira');
      return;
    }
    setSaving(true);
    try {
      await apiRequest('/accounts', {
        method: 'POST',
        body: {
          name: name.trim(),
          initial_balance: parseFloat(balanceNumeric || '0') || 0,
          color,
        },
      });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      setName('');
      setBalanceDisplay('');
      setBalanceNumeric('0');
      setModalOpen(false);
      bumpRefresh();
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Não foi possível criar a conta.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (acc: AccountDto) => {
    Alert.alert('Excluir conta', `Remover "${acc.name}"?`, [
      { text: 'Cancelar', style: 'cancel' },
      {
        text: 'Excluir',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/accounts/${acc.id}`, { method: 'DELETE' });
            await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
            bumpRefresh();
          } catch (err) {
            Alert.alert('Não foi possível excluir', err instanceof Error ? err.message : 'Erro');
          }
        },
      },
    ]);
  };

  return (
    <View style={[styles.root, { paddingTop: Math.max(12, insets.top + 8) }]}>
      <View style={styles.header}>
        <View>
          <Text style={styles.eyebrow}>Patrimônio líquido</Text>
          <Text style={styles.title}>Contas</Text>
        </View>
        <Pressable onPress={() => setModalOpen(true)} style={styles.addBtn}>
          <Plus size={16} color="#FFFFFF" />
          <Text style={styles.addBtnText}>Nova conta</Text>
        </Pressable>
      </View>

      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: insets.bottom + 112 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => void load()} tintColor={colors.cobalt} />
        }
      >
        <View style={styles.heroCard}>
          <Text style={styles.heroLabel}>Saldo total consolidado</Text>
          <Text style={styles.heroValue}>{privacyMode ? 'R$ •••••' : totalFormatted}</Text>
          <Text style={styles.heroSub}>{accounts.length} contas cadastradas</Text>
        </View>

        {accounts.map((acc) => (
          <View key={acc.id} style={styles.card}>
            <View style={styles.cardRow}>
              <View style={[styles.iconBox, { backgroundColor: `${acc.color}1A` }]}>
                <Landmark size={20} color={acc.color} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.accName}>{acc.name}</Text>
                <Text style={styles.accSub}>Saldo atual</Text>
              </View>
              <View style={{ alignItems: 'flex-end', gap: 6 }}>
                <Text style={styles.accVal}>
                  {privacyMode ? 'R$ •••••' : acc.formatted_current_balance}
                </Text>
                <Pressable onPress={() => handleDelete(acc)} hitSlop={8}>
                  <Trash2 size={15} color={colors.textLight} />
                </Pressable>
              </View>
            </View>
          </View>
        ))}
      </ScrollView>

      <Modal visible={modalOpen} animationType="slide" presentationStyle="pageSheet" onRequestClose={() => setModalOpen(false)}>
        <View style={[styles.modalRoot, { paddingTop: Math.max(20, insets.top + 8) }]}>
          <View style={styles.modalHeader}>
            <Text style={styles.modalTitle}>Nova Conta</Text>
            <Pressable onPress={() => setModalOpen(false)} style={styles.closeBtn}>
              <X size={20} color={colors.textSecondary} />
            </Pressable>
          </View>

          <View style={styles.modalBody}>
            <View style={styles.field}>
              <Text style={styles.label}>NOME DA CONTA</Text>
              <TextInput value={name} onChangeText={setName} placeholder="Ex: Nubank, Itaú" style={styles.input} />
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>SALDO INICIAL (R$)</Text>
              <TextInput
                value={balanceDisplay}
                onChangeText={(v) => {
                  const f = formatBankCurrency(v);
                  setBalanceDisplay(f.display);
                  setBalanceNumeric(f.numeric || '0');
                }}
                keyboardType="number-pad"
                placeholder="0,00"
                style={styles.input}
              />
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>COR</Text>
              <View style={styles.colorRow}>
                {ACCOUNT_COLORS.map((c) => (
                  <Pressable
                    key={c}
                    onPress={() => setColor(c)}
                    style={[
                      styles.colorDot,
                      { backgroundColor: c },
                      color === c && styles.colorDotActive,
                    ]}
                  />
                ))}
              </View>
            </View>

            <Pressable onPress={() => void handleCreate()} disabled={saving} style={styles.submitBtn}>
              {saving ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.submitText}>Salvar conta</Text>}
            </Pressable>
          </View>
        </View>
      </Modal>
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
    marginBottom: 14,
  },
  eyebrow: { fontSize: 12, fontWeight: '600', color: colors.textMuted },
  title: { fontSize: 25, fontWeight: '800', color: colors.text },
  addBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: colors.cobalt,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 12,
  },
  addBtnText: { fontSize: 12, fontWeight: '800', color: colors.white },
  scroll: { paddingHorizontal: 16, gap: 12 },
  heroCard: {
    backgroundColor: colors.text,
    borderRadius: radii.lg,
    padding: 20,
    ...shadows.card,
  },
  heroLabel: { fontSize: 12, fontWeight: '600', color: '#94A3B8' },
  heroValue: { fontSize: 28, fontWeight: '800', color: colors.white, marginTop: 6, fontVariant: ['tabular-nums'] },
  heroSub: { fontSize: 12, color: '#CBD5E1', marginTop: 4 },
  card: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 16,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  cardRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  iconBox: { width: 44, height: 44, borderRadius: 14, alignItems: 'center', justifyContent: 'center' },
  accName: { fontSize: 15, fontWeight: '800', color: colors.text },
  accSub: { fontSize: 12, color: colors.textMuted, marginTop: 2 },
  accVal: { fontSize: 16, fontWeight: '800', color: colors.text, fontVariant: ['tabular-nums'] },
  modalRoot: { flex: 1, backgroundColor: colors.white },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: colors.border,
  },
  modalTitle: { fontSize: 18, fontWeight: '800', color: colors.text },
  closeBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: colors.surfaceSubtle,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalBody: { padding: 20, gap: 16 },
  field: { gap: 6 },
  label: { fontSize: 11, fontWeight: '800', letterSpacing: 0.6, color: colors.textMuted },
  input: {
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.borderStrong,
    paddingHorizontal: 14,
    minHeight: 48,
    fontSize: 15,
    fontWeight: '600',
    color: colors.text,
  },
  colorRow: { flexDirection: 'row', gap: 12 },
  colorDot: { width: 34, height: 34, borderRadius: 17 },
  colorDotActive: { borderWidth: 3, borderColor: colors.text },
  submitBtn: {
    marginTop: 6,
    minHeight: 50,
    borderRadius: radii.md,
    backgroundColor: colors.cobalt,
    alignItems: 'center',
    justifyContent: 'center',
  },
  submitText: { fontSize: 15, fontWeight: '800', color: colors.white },
});

import * as Haptics from 'expo-haptics';
import { ArrowDown, ArrowUp, Check, Repeat, X } from 'lucide-react-native';
import React, { useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { apiRequest, formatBankCurrency, formatBRL } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { colors, radii } from '../theme';

type LaunchMode = 'single' | 'installment' | 'recurring';

function todayIso(): string {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export function TransactionSheetModal() {
  const insets = useSafeAreaInsets();
  const {
    txModalVisible,
    setTxModalVisible,
    accounts,
    categories,
    workspace,
    bumpRefresh,
  } = useAuth();

  const [type, setType] = useState<'expense' | 'income'>('expense');
  const [launchMode, setLaunchMode] = useState<LaunchMode>('single');
  const [description, setDescription] = useState('');
  const [amountDisplay, setAmountDisplay] = useState('');
  const [amountNumeric, setAmountNumeric] = useState('');
  const [categoryId, setCategoryId] = useState<number | null>(null);
  const [accountId, setAccountId] = useState<number | null>(null);
  const [dueDate, setDueDate] = useState(todayIso());
  const [paymentMethod, setPaymentMethod] = useState<'pix' | 'credit_card' | 'debit' | 'cash'>('pix');
  const [status, setStatus] = useState<'paid' | 'pending'>('paid');
  const [installments, setInstallments] = useState(2);
  const [frequency, setFrequency] = useState<'monthly' | 'weekly' | 'yearly'>('monthly');
  const [autoMarkPaid, setAutoMarkPaid] = useState(false);
  const [idempotencyKey, setIdempotencyKey] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const filteredCategories = useMemo(() => {
    const matches = categories.filter((c) => c.type === type);
    return matches.length > 0 ? matches : categories;
  }, [categories, type]);

  useEffect(() => {
    if (txModalVisible) {
      setIdempotencyKey(`mob_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`);
      setDueDate(todayIso());
      if (accounts.length > 0 && !accountId) {
        setAccountId(accounts[0].id);
      }
    }
  }, [txModalVisible, accounts, accountId]);

  useEffect(() => {
    if (categoryId && !filteredCategories.some((c) => c.id === categoryId)) {
      setCategoryId(null);
    }
  }, [filteredCategories, categoryId]);

  const handleClose = () => {
    if (submitting) return;
    setTxModalVisible(false);
  };

  const resetForm = () => {
    setDescription('');
    setAmountDisplay('');
    setAmountNumeric('');
    setLaunchMode('single');
    setInstallments(2);
    setFrequency('monthly');
    setAutoMarkPaid(false);
    setStatus('paid');
  };

  const handleAmountChange = (val: string) => {
    const formatted = formatBankCurrency(val);
    setAmountDisplay(formatted.display);
    setAmountNumeric(formatted.numeric);
  };

  const estimatedInstallment = useMemo(() => {
    const amt = parseFloat(amountNumeric) || 0;
    return formatBRL(amt / Math.max(2, installments));
  }, [amountNumeric, installments]);

  const handleSubmit = async () => {
    const numeric = parseFloat(amountNumeric);
    if (!description.trim()) {
      Alert.alert('Informe a descrição', 'Digite um nome para este lançamento.');
      return;
    }
    if (!numeric || numeric <= 0) {
      Alert.alert('Informe o valor', 'Digite um valor maior que zero.');
      return;
    }
    const chosenCat = categoryId ?? filteredCategories[0]?.id;
    const chosenAcc = accountId ?? accounts[0]?.id;
    if (!chosenCat || !chosenAcc) {
      Alert.alert('Dados incompletos', 'Selecione uma categoria e uma conta.');
      return;
    }

    setSubmitting(true);
    try {
      await apiRequest('/transactions', {
        method: 'POST',
        body: {
          description: description.trim(),
          amount: numeric,
          due_date: dueDate,
          category_id: chosenCat,
          account_id: chosenAcc,
          type,
          payment_method: paymentMethod,
          status,
          is_installment: type === 'expense' && launchMode === 'installment',
          total_installments: launchMode === 'installment' ? installments : undefined,
          is_recurring: launchMode === 'recurring',
          frequency: launchMode === 'recurring' ? frequency : undefined,
          auto_mark_paid: launchMode === 'recurring' ? autoMarkPaid : false,
          idempotency_key: idempotencyKey,
        },
      });

      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      resetForm();
      setTxModalVisible(false);
      bumpRefresh();
    } catch (err) {
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Error);
      Alert.alert('Erro ao salvar', err instanceof Error ? err.message : 'Tente novamente.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Modal
      visible={txModalVisible}
      animationType="slide"
      presentationStyle="pageSheet"
      onRequestClose={handleClose}
    >
      <KeyboardAvoidingView
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        style={styles.root}
      >
        {/* Header */}
        <View style={[styles.header, { paddingTop: Platform.OS === 'android' ? Math.max(16, insets.top) : 18 }]}>
          <View>
            <Text style={styles.title}>
              {type === 'expense' ? 'Nova Despesa' : 'Nova Receita'}
            </Text>
            <Text style={styles.subtitle}>
              {workspace?.is_solo ? 'Finanças pessoais' : 'Orçamento do casal'}
            </Text>
          </View>
          <Pressable onPress={handleClose} style={styles.closeBtn} hitSlop={8}>
            <X size={20} color={colors.textSecondary} />
          </Pressable>
        </View>

        <ScrollView
          style={styles.scroll}
          contentContainerStyle={[styles.content, { paddingBottom: Math.max(32, insets.bottom + 20) }]}
          keyboardShouldPersistTaps="handled"
        >
          {/* Type Switch */}
          <View style={styles.segmentRow}>
            <Pressable
              onPress={() => {
                void Haptics.selectionAsync();
                setType('expense');
              }}
              style={[styles.segmentBtn, type === 'expense' && styles.segmentActiveExpense]}
            >
              <ArrowDown size={15} color={type === 'expense' ? colors.coral : colors.textMuted} />
              <Text style={[styles.segmentText, type === 'expense' && { color: colors.coral }]}>
                Despesa
              </Text>
            </Pressable>
            <Pressable
              onPress={() => {
                void Haptics.selectionAsync();
                setType('income');
                if (launchMode === 'installment') setLaunchMode('single');
              }}
              style={[styles.segmentBtn, type === 'income' && styles.segmentActiveIncome]}
            >
              <ArrowUp size={15} color={type === 'income' ? colors.mint : colors.textMuted} />
              <Text style={[styles.segmentText, type === 'income' && { color: colors.mint }]}>
                Receita
              </Text>
            </Pressable>
          </View>

          {/* Launch Mode: À vista | Parcelado | Recorrente */}
          <View style={styles.modeBox}>
            <Text style={styles.label}>FORMA DE LANÇAMENTO</Text>
            <View style={styles.modeRow}>
              <Pressable
                onPress={() => {
                  void Haptics.selectionAsync();
                  setLaunchMode('single');
                }}
                style={[styles.modePill, launchMode === 'single' && styles.modePillActive]}
              >
                <Text style={[styles.modeText, launchMode === 'single' && styles.modeTextActive]}>
                  À vista
                </Text>
              </Pressable>

              {type === 'expense' && (
                <Pressable
                  onPress={() => {
                    void Haptics.selectionAsync();
                    setLaunchMode('installment');
                    setPaymentMethod('credit_card');
                  }}
                  style={[styles.modePill, launchMode === 'installment' && styles.modePillActive]}
                >
                  <Text
                    style={[styles.modeText, launchMode === 'installment' && styles.modeTextActive]}
                  >
                    Parcelado
                  </Text>
                </Pressable>
              )}

              <Pressable
                onPress={() => {
                  void Haptics.selectionAsync();
                  setLaunchMode('recurring');
                }}
                style={[styles.modePill, launchMode === 'recurring' && styles.modePillActive]}
              >
                <Repeat
                  size={13}
                  color={launchMode === 'recurring' ? colors.cobalt : colors.textSecondary}
                />
                <Text
                  style={[
                    styles.modeText,
                    launchMode === 'recurring' && { color: colors.cobalt, fontWeight: '800' },
                  ]}
                >
                  Recorrente
                </Text>
              </Pressable>
            </View>
          </View>

          {/* Bank-style Currency Input */}
          <View style={styles.field}>
            <Text style={styles.label}>
              {launchMode === 'installment'
                ? 'VALOR TOTAL DA COMPRA'
                : launchMode === 'recurring'
                  ? 'VALOR POR PERÍODO'
                  : 'VALOR'}
            </Text>
            <View style={styles.amountWrap}>
              <Text style={styles.currencyPrefix}>R$</Text>
              <TextInput
                value={amountDisplay}
                onChangeText={handleAmountChange}
                keyboardType="number-pad"
                placeholder="0,00"
                placeholderTextColor={colors.textLight}
                style={styles.amountInput}
                returnKeyType="next"
              />
            </View>
          </View>

          {/* Description */}
          <View style={styles.field}>
            <Text style={styles.label}>DESCRIÇÃO</Text>
            <TextInput
              value={description}
              onChangeText={setDescription}
              placeholder={
                launchMode === 'recurring'
                  ? 'Ex: Aluguel, Netflix, Academia'
                  : 'Ex: Mercado, Almoço, Farmácia'
              }
              placeholderTextColor={colors.textLight}
              style={styles.input}
              returnKeyType="done"
            />
          </View>

          {/* Installment Stepper */}
          {type === 'expense' && launchMode === 'installment' && (
            <View style={styles.amberCard}>
              <View style={styles.rowBetween}>
                <Text style={[styles.label, { color: colors.amber }]}>PARCELAS</Text>
                <Text style={styles.installmentEstimate}>
                  {installments}x de {estimatedInstallment}
                </Text>
              </View>
              <View style={styles.stepperRow}>
                <Pressable
                  onPress={() => setInstallments((n) => Math.max(2, n - 1))}
                  style={styles.stepperBtn}
                >
                  <Text style={styles.stepperBtnText}>−</Text>
                </Pressable>
                <Text style={styles.stepperCount}>{installments}x</Text>
                <Pressable
                  onPress={() => setInstallments((n) => Math.min(48, n + 1))}
                  style={styles.stepperBtn}
                >
                  <Text style={styles.stepperBtnText}>+</Text>
                </Pressable>
              </View>
            </View>
          )}

          {/* Recurring Schedule */}
          {launchMode === 'recurring' && (
            <View style={styles.cobaltCard}>
              <Text style={[styles.label, { color: colors.cobalt }]}>FREQUÊNCIA AUTOMÁTICA</Text>
              <View style={styles.chipRow}>
                {(
                  [
                    { key: 'monthly', label: 'Mensal' },
                    { key: 'weekly', label: 'Semanal' },
                    { key: 'yearly', label: 'Anual' },
                  ] as const
                ).map((item) => (
                  <Pressable
                    key={item.key}
                    onPress={() => setFrequency(item.key)}
                    style={[styles.chip, frequency === item.key && styles.chipActive]}
                  >
                    <Text style={[styles.chipText, frequency === item.key && styles.chipTextActive]}>
                      {item.label}
                    </Text>
                  </Pressable>
                ))}
              </View>
              <View style={styles.switchRow}>
                <Text style={styles.switchLabel}>Marcar próximos ciclos como pagos</Text>
                <Switch
                  value={autoMarkPaid}
                  onValueChange={setAutoMarkPaid}
                  trackColor={{ false: '#CBD5E1', true: '#93C5FD' }}
                  thumbColor={autoMarkPaid ? colors.cobalt : '#FFFFFF'}
                />
              </View>
            </View>
          )}

          {/* 1-Tap Category Chips */}
          <View style={styles.field}>
            <Text style={styles.label}>CATEGORIA</Text>
            <View style={styles.chipRow}>
              {filteredCategories.map((cat) => {
                const selected = (categoryId ?? filteredCategories[0]?.id) === cat.id;
                return (
                  <Pressable
                    key={cat.id}
                    onPress={() => {
                      void Haptics.selectionAsync();
                      setCategoryId(cat.id);
                    }}
                    style={[styles.chip, selected && styles.chipActive]}
                  >
                    <Text style={[styles.chipText, selected && styles.chipTextActive]}>
                      {cat.name}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          </View>

          {/* Account Chips */}
          <View style={styles.field}>
            <Text style={styles.label}>CONTA</Text>
            <View style={styles.chipRow}>
              {accounts.map((acc) => {
                const selected = (accountId ?? accounts[0]?.id) === acc.id;
                return (
                  <Pressable
                    key={acc.id}
                    onPress={() => {
                      void Haptics.selectionAsync();
                      setAccountId(acc.id);
                    }}
                    style={[styles.chip, selected && styles.chipActive]}
                  >
                    <Text style={[styles.chipText, selected && styles.chipTextActive]}>
                      {acc.name}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          </View>

          {/* Payment Method */}
          <View style={styles.field}>
            <Text style={styles.label}>MEIO DE PAGAMENTO</Text>
            <View style={styles.chipRow}>
              {(
                [
                  { key: 'pix', label: 'PIX' },
                  { key: 'credit_card', label: 'Crédito' },
                  { key: 'debit', label: 'Débito' },
                  { key: 'cash', label: 'Dinheiro' },
                ] as const
              ).map((m) => (
                <Pressable
                  key={m.key}
                  onPress={() => {
                    void Haptics.selectionAsync();
                    setPaymentMethod(m.key);
                  }}
                  style={[styles.chip, paymentMethod === m.key && styles.chipActive]}
                >
                  <Text style={[styles.chipText, paymentMethod === m.key && styles.chipTextActive]}>
                    {m.label}
                  </Text>
                </Pressable>
              ))}
            </View>
          </View>

          {/* Due Date & Status */}
          <View style={styles.field}>
            <Text style={styles.label}>DATA DE VENCIMENTO (AAAA-MM-DD)</Text>
            <TextInput
              value={dueDate}
              onChangeText={setDueDate}
              placeholder="2026-12-25"
              placeholderTextColor={colors.textLight}
              style={styles.input}
            />
          </View>

          <View style={styles.segmentRow}>
            <Pressable
              onPress={() => setStatus('paid')}
              style={[styles.segmentBtn, status === 'paid' && styles.segmentActiveIncome]}
            >
              <Text style={[styles.segmentText, status === 'paid' && { color: colors.mint }]}>
                Pago / Recebido
              </Text>
            </Pressable>
            <Pressable
              onPress={() => setStatus('pending')}
              style={[styles.segmentBtn, status === 'pending' && styles.segmentActiveAmber]}
            >
              <Text style={[styles.segmentText, status === 'pending' && { color: colors.amber }]}>
                Pendente
              </Text>
            </Pressable>
          </View>

          <Pressable
            onPress={() => void handleSubmit()}
            disabled={submitting}
            style={[styles.submitBtn, submitting && { opacity: 0.7 }]}
          >
            {submitting ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : (
              <>
                <Check size={18} color="#FFFFFF" strokeWidth={2.5} />
                <Text style={styles.submitText}>
                  {launchMode === 'recurring' ? 'Salvar recorrência' : 'Salvar lançamento'}
                </Text>
              </>
            )}
          </Pressable>
        </ScrollView>
      </KeyboardAvoidingView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  root: {
    flex: 1,
    backgroundColor: colors.card,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: colors.border,
  },
  title: {
    fontSize: 18,
    fontWeight: '800',
    color: colors.text,
  },
  subtitle: {
    fontSize: 12,
    color: colors.textMuted,
    marginTop: 2,
  },
  closeBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: colors.surfaceSubtle,
    alignItems: 'center',
    justifyContent: 'center',
  },
  scroll: { flex: 1 },
  content: {
    padding: 20,
    gap: 16,
  },
  segmentRow: {
    flexDirection: 'row',
    gap: 8,
    backgroundColor: '#F1F5F9',
    padding: 4,
    borderRadius: radii.md,
  },
  segmentBtn: {
    flex: 1,
    minHeight: 42,
    borderRadius: 11,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  segmentActiveExpense: {
    backgroundColor: colors.white,
  },
  segmentActiveIncome: {
    backgroundColor: colors.white,
  },
  segmentActiveAmber: {
    backgroundColor: colors.white,
  },
  segmentText: {
    fontSize: 13,
    fontWeight: '700',
    color: colors.textSecondary,
  },
  modeBox: {
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    padding: 12,
    gap: 8,
    borderWidth: 1,
    borderColor: colors.border,
  },
  modeRow: {
    flexDirection: 'row',
    gap: 6,
    backgroundColor: '#E2E8F0',
    padding: 3,
    borderRadius: 11,
  },
  modePill: {
    flex: 1,
    minHeight: 36,
    borderRadius: 9,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 4,
  },
  modePillActive: {
    backgroundColor: colors.white,
  },
  modeText: {
    fontSize: 12,
    fontWeight: '600',
    color: colors.textSecondary,
  },
  modeTextActive: {
    color: colors.text,
    fontWeight: '800',
  },
  field: {
    gap: 6,
  },
  label: {
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.6,
    color: colors.textMuted,
  },
  amountWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.borderStrong,
    paddingHorizontal: 14,
    minHeight: 54,
  },
  currencyPrefix: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.textLight,
    marginRight: 8,
  },
  amountInput: {
    flex: 1,
    fontSize: 24,
    fontWeight: '800',
    color: colors.text,
    fontVariant: ['tabular-nums'],
  },
  input: {
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.borderStrong,
    paddingHorizontal: 14,
    minHeight: 46,
    fontSize: 15,
    fontWeight: '600',
    color: colors.text,
  },
  amberCard: {
    backgroundColor: colors.amberSoft,
    borderRadius: radii.md,
    padding: 14,
    gap: 10,
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  cobaltCard: {
    backgroundColor: colors.cobaltSoft,
    borderRadius: radii.md,
    padding: 14,
    gap: 10,
    borderWidth: 1,
    borderColor: '#BFDBFE',
  },
  rowBetween: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  installmentEstimate: {
    fontSize: 13,
    fontWeight: '800',
    color: colors.text,
    fontVariant: ['tabular-nums'],
  },
  stepperRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 12,
  },
  stepperBtn: {
    width: 44,
    height: 40,
    borderRadius: 11,
    backgroundColor: colors.white,
    borderWidth: 1,
    borderColor: '#FCD34D',
    alignItems: 'center',
    justifyContent: 'center',
  },
  stepperBtnText: {
    fontSize: 20,
    fontWeight: '800',
    color: colors.amber,
  },
  stepperCount: {
    fontSize: 18,
    fontWeight: '800',
    color: colors.text,
    fontVariant: ['tabular-nums'],
  },
  chipRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  chip: {
    paddingHorizontal: 13,
    paddingVertical: 9,
    borderRadius: radii.pill,
    backgroundColor: colors.white,
    borderWidth: 1,
    borderColor: colors.borderStrong,
  },
  chipActive: {
    backgroundColor: colors.cobalt,
    borderColor: colors.cobalt,
  },
  chipText: {
    fontSize: 12,
    fontWeight: '700',
    color: colors.textSecondary,
  },
  chipTextActive: {
    color: colors.white,
  },
  switchRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 4,
  },
  switchLabel: {
    fontSize: 12,
    fontWeight: '700',
    color: '#1E3A8A',
    flex: 1,
    paddingRight: 8,
  },
  submitBtn: {
    marginTop: 6,
    minHeight: 52,
    borderRadius: radii.md,
    backgroundColor: colors.cobalt,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  submitText: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.white,
  },
});

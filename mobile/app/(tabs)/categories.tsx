import * as Haptics from 'expo-haptics';
import { Plus, Tag, Trash2, X } from 'lucide-react-native';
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
import { apiRequest } from '../../src/api/client';
import { useAuth } from '../../src/context/AuthContext';
import { colors, radii, shadows } from '../../src/theme';
import { CategoryDto } from '../../src/types';

const CAT_COLORS = ['#2563EB', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4'];

export default function CategoriesScreen() {
  const insets = useSafeAreaInsets();
  const { setCategories: setGlobalCategories, refreshVersion, bumpRefresh } = useAuth();

  const [categories, setCategories] = useState<CategoryDto[]>([]);
  const [refreshing, setRefreshing] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);
  const [name, setName] = useState('');
  const [type, setType] = useState<'expense' | 'income'>('expense');
  const [color, setColor] = useState(CAT_COLORS[0]);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const res = await apiRequest<{ data?: CategoryDto[] }>('/categories');
      const list = Array.isArray(res?.data) ? res.data : [];
      setCategories(list);
      setGlobalCategories(list);
    } catch {
      // Keep last known state if offline
    } finally {
      setRefreshing(false);
    }
  }, [setGlobalCategories]);

  useEffect(() => {
    void load();
  }, [load, refreshVersion]);

  const handleCreate = async () => {
    if (!name.trim()) {
      Alert.alert('Informe o nome', 'Ex: Pets, Educação, Freelance');
      return;
    }
    setSaving(true);
    try {
      await apiRequest('/categories', {
        method: 'POST',
        body: { name: name.trim(), type, color, icon: 'tag' },
      });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      setName('');
      setModalOpen(false);
      bumpRefresh();
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao criar categoria.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (cat: CategoryDto) => {
    Alert.alert('Excluir categoria', `Remover "${cat.name}"?`, [
      { text: 'Cancelar', style: 'cancel' },
      {
        text: 'Excluir',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/categories/${cat.id}`, { method: 'DELETE' });
            await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
            bumpRefresh();
          } catch (err) {
            Alert.alert('Não foi possível excluir', err instanceof Error ? err.message : 'Erro');
          }
        },
      },
    ]);
  };

  const expenses = categories.filter((c) => c.type === 'expense');
  const incomes = categories.filter((c) => c.type === 'income');

  return (
    <View style={[styles.root, { paddingTop: Math.max(12, insets.top + 8) }]}>
      <View style={styles.header}>
        <View>
          <Text style={styles.eyebrow}>Organização</Text>
          <Text style={styles.title}>Categorias</Text>
        </View>
        <Pressable onPress={() => setModalOpen(true)} style={styles.addBtn}>
          <Plus size={16} color="#FFFFFF" />
          <Text style={styles.addBtnText}>Nova</Text>
        </Pressable>
      </View>

      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: insets.bottom + 112 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => void load()} tintColor={colors.cobalt} />
        }
      >
        <Text style={styles.groupTitle}>Despesas ({expenses.length})</Text>
        <View style={styles.groupCard}>
          {expenses.map((cat) => (
            <View key={cat.id} style={styles.row}>
              <View style={[styles.iconBox, { backgroundColor: `${cat.color}1A` }]}>
                <Tag size={16} color={cat.color} />
              </View>
              <Text style={styles.catName}>{cat.name}</Text>
              <Pressable onPress={() => handleDelete(cat)} hitSlop={8}>
                <Trash2 size={15} color={colors.textLight} />
              </Pressable>
            </View>
          ))}
        </View>

        <Text style={styles.groupTitle}>Receitas ({incomes.length})</Text>
        <View style={styles.groupCard}>
          {incomes.map((cat) => (
            <View key={cat.id} style={styles.row}>
              <View style={[styles.iconBox, { backgroundColor: `${cat.color}1A` }]}>
                <Tag size={16} color={cat.color} />
              </View>
              <Text style={styles.catName}>{cat.name}</Text>
              <Pressable onPress={() => handleDelete(cat)} hitSlop={8}>
                <Trash2 size={15} color={colors.textLight} />
              </Pressable>
            </View>
          ))}
        </View>
      </ScrollView>

      <Modal visible={modalOpen} animationType="slide" presentationStyle="pageSheet" onRequestClose={() => setModalOpen(false)}>
        <View style={[styles.modalRoot, { paddingTop: Math.max(20, insets.top + 8) }]}>
          <View style={styles.modalHeader}>
            <Text style={styles.modalTitle}>Nova Categoria</Text>
            <Pressable onPress={() => setModalOpen(false)} style={styles.closeBtn}>
              <X size={20} color={colors.textSecondary} />
            </Pressable>
          </View>

          <View style={styles.modalBody}>
            <View style={styles.segmentRow}>
              <Pressable
                onPress={() => setType('expense')}
                style={[styles.segBtn, type === 'expense' && styles.segActive]}
              >
                <Text style={[styles.segText, type === 'expense' && { color: colors.coral }]}>Despesa</Text>
              </Pressable>
              <Pressable
                onPress={() => setType('income')}
                style={[styles.segBtn, type === 'income' && styles.segActive]}
              >
                <Text style={[styles.segText, type === 'income' && { color: colors.mint }]}>Receita</Text>
              </Pressable>
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>NOME</Text>
              <TextInput value={name} onChangeText={setName} placeholder="Ex: Educação, Investimentos" style={styles.input} />
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>COR</Text>
              <View style={styles.colorRow}>
                {CAT_COLORS.map((c) => (
                  <Pressable
                    key={c}
                    onPress={() => setColor(c)}
                    style={[styles.colorDot, { backgroundColor: c }, color === c && styles.colorDotActive]}
                  />
                ))}
              </View>
            </View>

            <Pressable onPress={() => void handleCreate()} disabled={saving} style={styles.submitBtn}>
              {saving ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.submitText}>Salvar categoria</Text>}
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
  groupTitle: { fontSize: 12, fontWeight: '800', color: colors.textMuted, textTransform: 'uppercase', letterSpacing: 0.6 },
  groupCard: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    borderWidth: 1,
    borderColor: colors.border,
    overflow: 'hidden',
    ...shadows.card,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: 16,
    paddingVertical: 13,
    borderBottomWidth: 1,
    borderBottomColor: colors.border,
  },
  iconBox: { width: 34, height: 34, borderRadius: 10, alignItems: 'center', justifyContent: 'center' },
  catName: { flex: 1, fontSize: 14, fontWeight: '700', color: colors.text },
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
  segmentRow: { flexDirection: 'row', backgroundColor: '#F1F5F9', padding: 4, borderRadius: radii.md, gap: 6 },
  segBtn: { flex: 1, minHeight: 40, borderRadius: 10, alignItems: 'center', justifyContent: 'center' },
  segActive: { backgroundColor: colors.white },
  segText: { fontSize: 13, fontWeight: '800', color: colors.textSecondary },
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

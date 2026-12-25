import * as Haptics from 'expo-haptics';
import { useRouter } from 'expo-router';
import { ArrowLeft, Bell, BellRing, CheckCheck, Send } from 'lucide-react-native';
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
import { NotificationDto } from '../src/types';

export default function NotificationsScreen() {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const { pushToken, enablePushNotifications, setUnreadNotifications } = useAuth();

  const [items, setItems] = useState<NotificationDto[]>([]);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const res = await apiRequest<{
        notifications?: NotificationDto[];
        unread_count?: number;
      }>('/notifications');
      setItems(Array.isArray(res?.notifications) ? res.notifications : []);
      setUnreadNotifications(res?.unread_count ?? 0);
    } catch {
      // Keep last known state if offline
    } finally {
      setRefreshing(false);
    }
  }, [setUnreadNotifications]);

  useEffect(() => {
    void load();
  }, [load]);

  const markAllRead = async () => {
    try {
      await apiRequest('/notifications/read-all', { method: 'POST' });
      await Haptics.selectionAsync();
      setUnreadNotifications(0);
      setItems((prev) => prev.map((n) => ({ ...n, read: true })));
    } catch {
      // Ignore if offline
    }
  };

  const handleEnablePush = async () => {
    const res = await enablePushNotifications();
    Alert.alert(res.ok ? 'Tudo certo!' : 'Atenção', res.message);
  };

  const handleSendTest = async () => {
    try {
      const res = await apiRequest<{ message: string }>('/notifications/test', { method: 'POST' });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      Alert.alert('Enviado', res.message);
      void load();
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao enviar teste.');
    }
  };

  return (
    <View style={[styles.root, { paddingTop: Math.max(12, insets.top + 8) }]}>
      <View style={styles.topBar}>
        <Pressable onPress={() => router.back()} style={styles.backBtn}>
          <ArrowLeft size={20} color={colors.text} />
        </Pressable>
        <Text style={styles.title}>Notificações</Text>
        <Pressable onPress={() => void markAllRead()} style={styles.backBtn}>
          <CheckCheck size={19} color={colors.cobalt} />
        </Pressable>
      </View>

      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: insets.bottom + 36 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => void load()} tintColor={colors.cobalt} />
        }
      >
        {/* Native Push Activation Banner */}
        <View style={styles.pushCard}>
          <View style={styles.pushRow}>
            <BellRing size={20} color={colors.cobalt} />
            <View style={{ flex: 1 }}>
              <Text style={styles.pushTitle}>
                {pushToken ? 'Push nativo ativo' : 'Ativar alertas no aparelho'}
              </Text>
              <Text style={styles.pushSub}>
                Receba avisos instantâneos de vencimentos e lançamentos na barra do celular.
              </Text>
            </View>
          </View>

          <View style={styles.pushActions}>
            {!pushToken && (
              <Pressable onPress={() => void handleEnablePush()} style={styles.primaryBtn}>
                <Text style={styles.primaryText}>Ativar push</Text>
              </Pressable>
            )}
            <Pressable onPress={() => void handleSendTest()} style={styles.secondaryBtn}>
              <Send size={14} color={colors.text} />
              <Text style={styles.secondaryText}>Testar alerta</Text>
            </Pressable>
          </View>
        </View>

        {items.length === 0 ? (
          <View style={styles.emptyCard}>
            <Bell size={26} color={colors.textLight} />
            <Text style={styles.emptyTitle}>Tudo tranquilo por aqui</Text>
            <Text style={styles.emptySub}>Seus alertas financeiros aparecerão aqui.</Text>
          </View>
        ) : (
          items.map((item) => (
            <View key={item.id} style={[styles.notifCard, !item.read && styles.notifUnread]}>
              <View style={styles.notifTop}>
                <Text style={styles.notifTitle}>{item.title}</Text>
                <Text style={styles.notifTime}>{item.time_ago}</Text>
              </View>
              <Text style={styles.notifBody}>{item.body}</Text>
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
  scroll: { paddingHorizontal: 16, gap: 12 },
  pushCard: {
    backgroundColor: colors.cobaltSoft,
    borderRadius: radii.lg,
    padding: 16,
    borderWidth: 1,
    borderColor: '#BFDBFE',
    gap: 12,
  },
  pushRow: { flexDirection: 'row', alignItems: 'flex-start', gap: 12 },
  pushTitle: { fontSize: 14, fontWeight: '800', color: colors.text },
  pushSub: { fontSize: 12, color: colors.textSecondary, marginTop: 2 },
  pushActions: { flexDirection: 'row', gap: 8 },
  primaryBtn: {
    backgroundColor: colors.cobalt,
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: 10,
  },
  primaryText: { fontSize: 12, fontWeight: '800', color: colors.white },
  secondaryBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: colors.white,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: colors.borderStrong,
  },
  secondaryText: { fontSize: 12, fontWeight: '800', color: colors.text },
  notifCard: {
    backgroundColor: colors.white,
    borderRadius: radii.md,
    padding: 15,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 5,
    ...shadows.card,
  },
  notifUnread: { borderColor: '#93C5FD', backgroundColor: '#F8FBFF' },
  notifTop: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 },
  notifTitle: { fontSize: 14, fontWeight: '800', color: colors.text, flex: 1 },
  notifTime: { fontSize: 11, color: colors.textLight },
  notifBody: { fontSize: 13, color: colors.textSecondary, lineHeight: 18 },
  emptyCard: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 28,
    alignItems: 'center',
    gap: 6,
    borderWidth: 1,
    borderColor: colors.border,
  },
  emptyTitle: { fontSize: 14, fontWeight: '800', color: colors.text },
  emptySub: { fontSize: 12, color: colors.textMuted },
});

import * as Haptics from 'expo-haptics';
import * as ImagePicker from 'expo-image-picker';
import { useRouter } from 'expo-router';
import { ArrowLeft, BellRing, Camera, Fingerprint, LogOut } from 'lucide-react-native';
import React, { useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Pressable,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { apiRequest } from '../src/api/client';
import { UserAvatar } from '../src/components/UserAvatar';
import { useAuth } from '../src/context/AuthContext';
import { colors, radii, shadows } from '../src/theme';

export default function ProfileScreen() {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const {
    user,
    biometricSupported,
    biometricEnabled,
    setBiometricPreference,
    pushToken,
    enablePushNotifications,
    refreshProfile,
    bumpRefresh,
    logout,
  } = useAuth();

  const [name, setName] = useState(user?.name ?? '');
  const [email, setEmail] = useState(user?.email ?? '');
  const [saving, setSaving] = useState(false);
  const [uploadingAvatar, setUploadingAvatar] = useState(false);

  const pickAvatar = async () => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      Alert.alert('Permissão necessária', 'Autorize o acesso às fotos para trocar sua foto de perfil.');
      return;
    }

    const picked = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.75,
    });

    if (picked.canceled || !picked.assets[0]) return;

    const asset = picked.assets[0];
    setUploadingAvatar(true);

    try {
      const form = new FormData();
      form.append('name', name.trim() || user?.name || '');
      form.append('email', email.trim() || user?.email || '');
      form.append('avatar', {
        uri: asset.uri,
        name: asset.fileName || 'avatar.jpg',
        type: asset.mimeType || 'image/jpeg',
      } as unknown as Blob);

      await apiRequest('/profile', { method: 'POST', body: form, isMultipart: true });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      await refreshProfile();
      bumpRefresh();
      Alert.alert('Foto atualizada', 'Sua nova foto de perfil já está visível no app.');
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Falha ao enviar foto.');
    } finally {
      setUploadingAvatar(false);
    }
  };

  const saveProfile = async () => {
    if (!name.trim() || !email.trim()) return;
    setSaving(true);
    try {
      await apiRequest('/profile', {
        method: 'POST',
        body: { name: name.trim(), email: email.trim() },
      });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      await refreshProfile();
      Alert.alert('Perfil atualizado', 'Seus dados foram salvos com sucesso.');
    } catch (err) {
      Alert.alert('Erro', err instanceof Error ? err.message : 'Não foi possível salvar.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <View style={[styles.root, { paddingTop: Math.max(12, insets.top + 8) }]}>
      <View style={styles.topBar}>
        <Pressable onPress={() => router.back()} style={styles.backBtn}>
          <ArrowLeft size={20} color={colors.text} />
        </Pressable>
        <Text style={styles.title}>Meu Perfil</Text>
        <View style={{ width: 40 }} />
      </View>

      <ScrollView contentContainerStyle={[styles.scroll, { paddingBottom: insets.bottom + 40 }]}>
        {/* Avatar & Info Card */}
        <View style={styles.card}>
          <View style={styles.avatarRow}>
            <UserAvatar
              avatarUrl={user?.avatar_url}
              initials={user?.initials ?? 'DF'}
              size={64}
              tone="cobalt"
            />
            <View style={{ flex: 1, gap: 6 }}>
              <Text style={styles.nameHeading}>{user?.name}</Text>
              <Pressable
                onPress={() => void pickAvatar()}
                disabled={uploadingAvatar}
                style={styles.photoBtn}
              >
                {uploadingAvatar ? (
                  <ActivityIndicator size="small" color={colors.cobalt} />
                ) : (
                  <>
                    <Camera size={14} color={colors.cobalt} />
                    <Text style={styles.photoBtnText}>Trocar foto de perfil</Text>
                  </>
                )}
              </Pressable>
            </View>
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>NOME</Text>
            <TextInput value={name} onChangeText={setName} style={styles.input} />
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>E-MAIL</Text>
            <TextInput
              value={email}
              onChangeText={setEmail}
              keyboardType="email-address"
              autoCapitalize="none"
              style={styles.input}
            />
          </View>

          <Pressable onPress={() => void saveProfile()} disabled={saving} style={styles.primaryBtn}>
            {saving ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : (
              <Text style={styles.primaryText}>Salvar perfil</Text>
            )}
          </Pressable>
        </View>

        {/* Native Security & Push */}
        <View style={styles.card}>
          <View style={styles.settingRow}>
            <View style={styles.settingIcon}>
              <Fingerprint size={19} color={colors.cobalt} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.settingTitle}>Bloqueio por Biometria</Text>
              <Text style={styles.settingSub}>
                {biometricSupported
                  ? 'Pedir Digital ou Face ID ao abrir o app'
                  : 'Biometria não configurada neste aparelho'}
              </Text>
            </View>
            <Switch
              value={biometricEnabled}
              disabled={!biometricSupported}
              onValueChange={(val) => void setBiometricPreference(val)}
              trackColor={{ false: '#CBD5E1', true: '#93C5FD' }}
              thumbColor={biometricEnabled ? colors.cobalt : '#FFFFFF'}
            />
          </View>

          <View style={styles.divider} />

          <View style={styles.settingRow}>
            <View style={[styles.settingIcon, { backgroundColor: colors.mintSoft }]}>
              <BellRing size={19} color={colors.mint} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.settingTitle}>Notificações Push Nativas</Text>
              <Text style={styles.settingSub}>
                {pushToken ? 'Ativadas neste smartphone' : 'Toque para ativar alertas na bandeja'}
              </Text>
            </View>
            <Pressable
              onPress={async () => {
                const res = await enablePushNotifications();
                Alert.alert(res.ok ? 'Ativado!' : 'Atenção', res.message);
              }}
              style={styles.smallBtn}
            >
              <Text style={styles.smallBtnText}>{pushToken ? 'Revalidar' : 'Ativar'}</Text>
            </Pressable>
          </View>
        </View>

        {/* Logout */}
        <Pressable
          onPress={() =>
            Alert.alert('Sair da conta', 'Deseja encerrar a sessão neste aparelho?', [
              { text: 'Cancelar', style: 'cancel' },
              { text: 'Sair', style: 'destructive', onPress: () => void logout() },
            ])
          }
          style={styles.logoutBtn}
        >
          <LogOut size={17} color={colors.coral} />
          <Text style={styles.logoutText}>Sair da conta</Text>
        </Pressable>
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
  scroll: { paddingHorizontal: 16, gap: 14 },
  card: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 18,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 14,
    ...shadows.card,
  },
  avatarRow: { flexDirection: 'row', alignItems: 'center', gap: 14 },
  nameHeading: { fontSize: 17, fontWeight: '800', color: colors.text },
  photoBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    alignSelf: 'flex-start',
    backgroundColor: colors.cobaltSoft,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 10,
  },
  photoBtnText: { fontSize: 12, fontWeight: '800', color: colors.cobalt },
  field: { gap: 6 },
  label: { fontSize: 11, fontWeight: '800', letterSpacing: 0.6, color: colors.textMuted },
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
  primaryBtn: {
    minHeight: 48,
    borderRadius: radii.md,
    backgroundColor: colors.cobalt,
    alignItems: 'center',
    justifyContent: 'center',
  },
  primaryText: { fontSize: 14, fontWeight: '800', color: colors.white },
  settingRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  settingIcon: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: colors.cobaltSoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  settingTitle: { fontSize: 14, fontWeight: '800', color: colors.text },
  settingSub: { fontSize: 12, color: colors.textMuted, marginTop: 2 },
  divider: { height: 1, backgroundColor: colors.border },
  smallBtn: {
    backgroundColor: colors.surfaceSubtle,
    borderWidth: 1,
    borderColor: colors.borderStrong,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 10,
  },
  smallBtnText: { fontSize: 12, fontWeight: '800', color: colors.text },
  logoutBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: colors.coralSoft,
    borderRadius: radii.md,
    minHeight: 50,
    borderWidth: 1,
    borderColor: '#FECDD3',
  },
  logoutText: { fontSize: 14, fontWeight: '800', color: colors.coral },
});

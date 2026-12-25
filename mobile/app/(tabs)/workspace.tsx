import * as Haptics from 'expo-haptics';
import { useRouter } from 'expo-router';
import { Repeat, Share2, UserRound, UsersRound } from 'lucide-react-native';
import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { apiRequest } from '../../src/api/client';
import { UserAvatar } from '../../src/components/UserAvatar';
import { useAuth } from '../../src/context/AuthContext';
import { colors, radii, shadows } from '../../src/theme';

export default function WorkspaceScreen() {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const { workspace, refreshProfile, bumpRefresh } = useAuth();

  const [name, setName] = useState(workspace?.name ?? '');
  const [mode, setMode] = useState<'solo' | 'couple'>(workspace?.mode ?? 'couple');
  const [inviteInput, setInviteInput] = useState('');
  const [saving, setSaving] = useState(false);
  const [joining, setJoining] = useState(false);

  useEffect(() => {
    if (workspace) {
      setName(workspace.name);
      setMode(workspace.mode);
    }
  }, [workspace]);

  const members = Array.isArray(workspace?.members) ? workspace.members : [];
  const hasTwoMembers = members.length > 1;
  const isSolo = workspace?.is_solo ?? false;

  const handleSave = async () => {
    if (!name.trim()) return;
    setSaving(true);
    try {
      await apiRequest('/workspace', {
        method: 'PUT',
        body: { name: name.trim(), mode },
      });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      await refreshProfile();
      bumpRefresh();
      Alert.alert('Salvo', mode === 'solo' ? 'Modo individual ativado.' : 'Configurações atualizadas.');
    } catch (err) {
      Alert.alert('Atenção', err instanceof Error ? err.message : 'Erro ao atualizar espaço.');
    } finally {
      setSaving(false);
    }
  };

  const handleJoin = async () => {
    const code = inviteInput.trim().toUpperCase();
    if (code.length !== 8) {
      Alert.alert('Código inválido', 'O código de convite possui 8 caracteres.');
      return;
    }
    setJoining(true);
    try {
      await apiRequest('/workspace/join', {
        method: 'POST',
        body: { invite_code: code },
      });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      setInviteInput('');
      await refreshProfile();
      bumpRefresh();
      Alert.alert('Conectado!', 'Você entrou no workspace do seu par.');
    } catch (err) {
      Alert.alert('Não foi possível entrar', err instanceof Error ? err.message : 'Código inválido.');
    } finally {
      setJoining(false);
    }
  };

  const handleShareCode = async () => {
    if (!workspace?.invite_code) return;
    await Share.share({
      message: `Entre no nosso espaço financeiro no DuoFin usando o código: ${workspace.invite_code}`,
    });
  };

  return (
    <View style={[styles.root, { paddingTop: Math.max(12, insets.top + 8) }]}>
      <View style={styles.header}>
        <Text style={styles.eyebrow}>{isSolo ? 'Finanças pessoais' : 'Espaço compartilhado'}</Text>
        <Text style={styles.title}>{isSolo ? 'Meu Espaço' : 'Workspace & Casal'}</Text>
      </View>

      <ScrollView contentContainerStyle={[styles.scroll, { paddingBottom: insets.bottom + 114 }]}>
        {/* Quick link to Recurring */}
        <Pressable onPress={() => router.push('/recurring')} style={styles.quickCard}>
          <View style={styles.quickIcon}>
            <Repeat size={18} color={colors.cobalt} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.quickTitle}>Compras & Contas Recorrentes</Text>
            <Text style={styles.quickSub}>Aluguel, assinaturas e salários automáticos</Text>
          </View>
          <Text style={styles.chevron}>›</Text>
        </Pressable>

        {/* Settings & Mode Switcher */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Modo de uso</Text>
          <Text style={styles.cardSub}>Alterne entre uso individual ou compartilhado a dois.</Text>

          <View style={styles.modeRow}>
            <Pressable
              disabled={hasTwoMembers}
              onPress={() => {
                void Haptics.selectionAsync();
                setMode('solo');
              }}
              style={[
                styles.modeCard,
                mode === 'solo' && styles.modeCardActive,
                hasTwoMembers && { opacity: 0.45 },
              ]}
            >
              <UserRound size={18} color={mode === 'solo' ? colors.cobalt : colors.textSecondary} />
              <Text style={styles.modeTitle}>Individual</Text>
              <Text style={styles.modeDesc}>1 pessoa</Text>
            </Pressable>

            <Pressable
              onPress={() => {
                void Haptics.selectionAsync();
                setMode('couple');
              }}
              style={[styles.modeCard, mode === 'couple' && styles.modeCardActive]}
            >
              <UsersRound size={18} color={mode === 'couple' ? colors.cobalt : colors.textSecondary} />
              <Text style={styles.modeTitle}>Em casal</Text>
              <Text style={styles.modeDesc}>Até 2 pessoas</Text>
            </Pressable>
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>NOME DO ESPAÇO</Text>
            <TextInput value={name} onChangeText={setName} style={styles.input} />
          </View>

          <Pressable onPress={() => void handleSave()} disabled={saving} style={styles.primaryBtn}>
            {saving ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : (
              <Text style={styles.primaryText}>Salvar alterações</Text>
            )}
          </Pressable>
        </View>

        {/* Members */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>
            {isSolo ? 'Titular' : `Membros (${members.length || 1}/2)`}
          </Text>
          <View style={{ gap: 10, marginTop: 10 }}>
            {members.map((m, i) => (
              <View key={m.id} style={styles.memberRow}>
                <UserAvatar
                  avatarUrl={m.avatar_url}
                  initials={m.initials}
                  size={38}
                  tone={i === 0 ? 'cobalt' : 'teal'}
                />
                <View style={{ flex: 1 }}>
                  <Text style={styles.memberName}>
                    {m.name} {m.is_me ? '(você)' : ''}
                  </Text>
                  <Text style={styles.memberEmail}>{m.email}</Text>
                </View>
              </View>
            ))}
          </View>
        </View>

        {/* Invite Code (Couple mode only) */}
        {!isSolo && workspace && (
          <View style={styles.card}>
            <Text style={styles.cardTitle}>Código de convite</Text>
            <Text style={styles.cardSub}>Envie este código para conectar seu parceiro(a).</Text>

            <View style={styles.codeBox}>
              <Text style={styles.codeText}>{workspace.invite_code}</Text>
              <Pressable onPress={() => void handleShareCode()} style={styles.shareBtn}>
                <Share2 size={15} color="#FFFFFF" />
                <Text style={styles.shareText}>Enviar</Text>
              </Pressable>
            </View>

            <View style={styles.divider} />

            <Text style={styles.label}>ENTRAR NO ESPAÇO DO PARCEIRO</Text>
            <View style={styles.joinRow}>
              <TextInput
                value={inviteInput}
                onChangeText={(t) => setInviteInput(t.toUpperCase())}
                maxLength={8}
                autoCapitalize="characters"
                placeholder="EX: DUOFIN01"
                placeholderTextColor={colors.textLight}
                style={[styles.input, { flex: 1 }]}
              />
              <Pressable onPress={() => void handleJoin()} disabled={joining} style={styles.joinBtn}>
                {joining ? (
                  <ActivityIndicator color="#FFFFFF" />
                ) : (
                  <Text style={styles.primaryText}>Entrar</Text>
                )}
              </Pressable>
            </View>
          </View>
        )}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.canvas },
  header: { paddingHorizontal: 16, marginBottom: 14 },
  eyebrow: { fontSize: 12, fontWeight: '600', color: colors.textMuted },
  title: { fontSize: 25, fontWeight: '800', color: colors.text },
  scroll: { paddingHorizontal: 16, gap: 14 },
  quickCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 16,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  quickIcon: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: colors.cobaltSoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  quickTitle: { fontSize: 14, fontWeight: '800', color: colors.text },
  quickSub: { fontSize: 12, color: colors.textMuted, marginTop: 2 },
  chevron: { fontSize: 22, color: colors.textLight, fontWeight: '700' },
  card: {
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 18,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 10,
    ...shadows.card,
  },
  cardTitle: { fontSize: 16, fontWeight: '800', color: colors.text },
  cardSub: { fontSize: 12, color: colors.textMuted, marginTop: -6 },
  modeRow: { flexDirection: 'row', gap: 10, marginTop: 4 },
  modeCard: {
    flex: 1,
    borderRadius: radii.md,
    borderWidth: 1.5,
    borderColor: colors.borderStrong,
    padding: 13,
    gap: 4,
  },
  modeCardActive: { borderColor: colors.cobalt, backgroundColor: colors.cobaltSoft },
  modeTitle: { fontSize: 13, fontWeight: '800', color: colors.text, marginTop: 2 },
  modeDesc: { fontSize: 11, color: colors.textMuted },
  field: { gap: 6, marginTop: 4 },
  label: { fontSize: 11, fontWeight: '800', letterSpacing: 0.6, color: colors.textMuted },
  input: {
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.borderStrong,
    paddingHorizontal: 14,
    minHeight: 46,
    fontSize: 15,
    fontWeight: '700',
    color: colors.text,
  },
  primaryBtn: {
    marginTop: 4,
    minHeight: 48,
    borderRadius: radii.md,
    backgroundColor: colors.cobalt,
    alignItems: 'center',
    justifyContent: 'center',
  },
  primaryText: { fontSize: 14, fontWeight: '800', color: colors.white },
  memberRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  memberName: { fontSize: 14, fontWeight: '700', color: colors.text },
  memberEmail: { fontSize: 12, color: colors.textMuted },
  codeBox: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: colors.surfaceSubtle,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.borderStrong,
    paddingLeft: 16,
    paddingRight: 8,
    paddingVertical: 8,
  },
  codeText: { fontSize: 18, fontWeight: '800', letterSpacing: 3, color: colors.text },
  shareBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: colors.text,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 10,
  },
  shareText: { fontSize: 12, fontWeight: '800', color: colors.white },
  divider: { height: 1, backgroundColor: colors.border, marginVertical: 6 },
  joinRow: { flexDirection: 'row', gap: 8 },
  joinBtn: {
    backgroundColor: colors.cobalt,
    paddingHorizontal: 18,
    borderRadius: radii.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
});

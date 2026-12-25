import * as Haptics from 'expo-haptics';
import { Link } from 'expo-router';
import { ArrowRight, UserRound, UsersRound } from 'lucide-react-native';
import React, { useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { BrandMark } from '../../src/components/BrandMark';
import { useAuth } from '../../src/context/AuthContext';
import { colors, radii, shadows } from '../../src/theme';

export default function RegisterScreen() {
  const insets = useSafeAreaInsets();
  const { register } = useAuth();

  const [mode, setMode] = useState<'solo' | 'couple'>('solo');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const handleSubmit = async () => {
    if (!name.trim() || !email.trim() || !password) {
      setError('Preencha todos os campos obrigatórios.');
      return;
    }
    if (password !== confirm) {
      setError('As senhas não conferem.');
      return;
    }

    setLoading(true);
    setError('');
    try {
      await register({
        name: name.trim(),
        email: email.trim(),
        password,
        password_confirmation: confirm,
        workspace_mode: mode,
      });
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
    } catch (err) {
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Error);
      setError(err instanceof Error ? err.message : 'Não foi possível criar a conta.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <KeyboardAvoidingView
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      style={styles.root}
    >
      <ScrollView
        contentContainerStyle={[
          styles.container,
          { paddingTop: Math.max(36, insets.top + 20), paddingBottom: Math.max(32, insets.bottom + 20) },
        ]}
        keyboardShouldPersistTaps="handled"
      >
        <View style={styles.brandRow}>
          <BrandMark size="sm" />
          <Text style={styles.brandTitle}>DuoFin</Text>
        </View>

        <View style={styles.card}>
          <Text style={styles.heading}>Criar sua conta</Text>
          <Text style={styles.subheading}>Escolha como deseja gerenciar suas finanças.</Text>

          {error !== '' && (
            <View style={styles.errorBox}>
              <Text style={styles.errorText}>{error}</Text>
            </View>
          )}

          {/* Mode Selector: Individual vs Em Casal */}
          <View style={styles.modeGrid}>
            <Pressable
              onPress={() => {
                void Haptics.selectionAsync();
                setMode('solo');
              }}
              style={[styles.modeCard, mode === 'solo' && styles.modeCardActive]}
            >
              <View style={[styles.modeIcon, mode === 'solo' && styles.modeIconActive]}>
                <UserRound size={18} color={mode === 'solo' ? '#FFFFFF' : colors.textSecondary} />
              </View>
              <Text style={styles.modeTitle}>Individual</Text>
              <Text style={styles.modeDesc}>1 pessoa · Finanças pessoais</Text>
            </Pressable>

            <Pressable
              onPress={() => {
                void Haptics.selectionAsync();
                setMode('couple');
              }}
              style={[styles.modeCard, mode === 'couple' && styles.modeCardActive]}
            >
              <View style={[styles.modeIcon, mode === 'couple' && styles.modeIconActive]}>
                <UsersRound size={18} color={mode === 'couple' ? '#FFFFFF' : colors.textSecondary} />
              </View>
              <Text style={styles.modeTitle}>Em casal</Text>
              <Text style={styles.modeDesc}>2 pessoas · Orçamento a dois</Text>
            </Pressable>
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>NOME COMPLETO</Text>
            <TextInput
              value={name}
              onChangeText={setName}
              placeholder="Ex: Gabriel Silva"
              placeholderTextColor={colors.textLight}
              style={styles.input}
            />
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>E-MAIL</Text>
            <TextInput
              value={email}
              onChangeText={setEmail}
              keyboardType="email-address"
              autoCapitalize="none"
              autoCorrect={false}
              placeholder="nome@exemplo.com"
              placeholderTextColor={colors.textLight}
              style={styles.input}
            />
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>SENHA</Text>
            <TextInput
              value={password}
              onChangeText={setPassword}
              secureTextEntry
              placeholder="Mínimo 8 caracteres"
              placeholderTextColor={colors.textLight}
              style={styles.input}
            />
          </View>

          <View style={styles.field}>
            <Text style={styles.label}>CONFIRMAR SENHA</Text>
            <TextInput
              value={confirm}
              onChangeText={setConfirm}
              secureTextEntry
              placeholder="Repita sua senha"
              placeholderTextColor={colors.textLight}
              style={styles.input}
            />
          </View>

          <Pressable
            onPress={() => void handleSubmit()}
            disabled={loading}
            style={[styles.primaryBtn, loading && { opacity: 0.7 }]}
          >
            {loading ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : (
              <>
                <Text style={styles.primaryText}>Criar conta e começar</Text>
                <ArrowRight size={17} color="#FFFFFF" />
              </>
            )}
          </Pressable>

          <View style={styles.footerRow}>
            <Text style={styles.footerText}>Já possui conta?</Text>
            <Link href="/(auth)/login" asChild>
              <Pressable>
                <Text style={styles.footerLink}>Entrar</Text>
              </Pressable>
            </Link>
          </View>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.canvas },
  container: { flexGrow: 1, justifyContent: 'center', paddingHorizontal: 20 },
  brandRow: { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 18 },
  brandTitle: { fontSize: 20, fontWeight: '800', color: colors.text },
  card: {
    backgroundColor: colors.card,
    borderRadius: radii.xl,
    padding: 22,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 14,
    ...shadows.card,
  },
  heading: { fontSize: 21, fontWeight: '800', color: colors.text },
  subheading: { fontSize: 13, color: colors.textMuted, marginTop: -8 },
  errorBox: {
    backgroundColor: colors.coralSoft,
    borderRadius: radii.sm,
    padding: 12,
    borderWidth: 1,
    borderColor: '#FECDD3',
  },
  errorText: { fontSize: 12, fontWeight: '700', color: colors.coral },
  modeGrid: { flexDirection: 'row', gap: 10 },
  modeCard: {
    flex: 1,
    borderRadius: radii.md,
    borderWidth: 1.5,
    borderColor: colors.borderStrong,
    backgroundColor: colors.white,
    padding: 12,
    gap: 5,
  },
  modeCardActive: {
    borderColor: colors.cobalt,
    backgroundColor: colors.cobaltSoft,
  },
  modeIcon: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: '#F1F5F9',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 2,
  },
  modeIconActive: { backgroundColor: colors.cobalt },
  modeTitle: { fontSize: 13, fontWeight: '800', color: colors.text },
  modeDesc: { fontSize: 11, color: colors.textMuted },
  field: { gap: 5 },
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
    marginTop: 4,
    minHeight: 50,
    borderRadius: radii.md,
    backgroundColor: colors.cobalt,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  primaryText: { fontSize: 15, fontWeight: '800', color: colors.white },
  footerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: colors.border,
  },
  footerText: { fontSize: 13, color: colors.textMuted },
  footerLink: { fontSize: 13, fontWeight: '800', color: colors.cobalt },
});

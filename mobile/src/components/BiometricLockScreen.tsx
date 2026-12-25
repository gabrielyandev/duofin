import { Fingerprint, LogOut } from 'lucide-react-native';
import React, { useEffect } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useAuth } from '../context/AuthContext';
import { colors, radii } from '../theme';
import { BrandMark } from './BrandMark';

export function BiometricLockScreen() {
  const { user, unlockWithBiometrics, logout } = useAuth();

  useEffect(() => {
    void unlockWithBiometrics();
  }, [unlockWithBiometrics]);

  return (
    <View style={styles.root}>
      <BrandMark size="lg" />
      <Text style={styles.title}>DuoFin bloqueado</Text>
      <Text style={styles.subtitle}>
        Confirme sua biometria para continuar como {user?.first_name ?? 'usuário'}.
      </Text>

      <Pressable onPress={() => void unlockWithBiometrics()} style={styles.primaryBtn}>
        <Fingerprint size={20} color="#FFFFFF" />
        <Text style={styles.primaryText}>Desbloquear com Biometria</Text>
      </Pressable>

      <Pressable onPress={() => void logout()} style={styles.secondaryBtn}>
        <LogOut size={16} color={colors.textSecondary} />
        <Text style={styles.secondaryText}>Entrar com outra conta</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  root: {
    flex: 1,
    backgroundColor: colors.canvas,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 28,
  },
  title: {
    fontSize: 22,
    fontWeight: '800',
    color: colors.text,
    marginTop: 18,
  },
  subtitle: {
    fontSize: 13,
    color: colors.textMuted,
    textAlign: 'center',
    marginTop: 6,
    marginBottom: 28,
    maxWidth: 280,
  },
  primaryBtn: {
    width: '100%',
    maxWidth: 300,
    minHeight: 52,
    borderRadius: radii.md,
    backgroundColor: colors.cobalt,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 10,
  },
  primaryText: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.white,
  },
  secondaryBtn: {
    marginTop: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    padding: 12,
  },
  secondaryText: {
    fontSize: 13,
    fontWeight: '700',
    color: colors.textSecondary,
  },
});

import * as SplashScreen from 'expo-splash-screen';
import { Stack, useRouter, useSegments } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect } from 'react';
import { ActivityIndicator, StyleSheet, Text, View } from 'react-native';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { BiometricLockScreen } from '../src/components/BiometricLockScreen';
import { BrandMark } from '../src/components/BrandMark';
import { ErrorBoundary } from '../src/components/ErrorBoundary';
import { TransactionSheetModal } from '../src/components/TransactionSheetModal';
import { AuthProvider, useAuth } from '../src/context/AuthContext';
import { colors } from '../src/theme';

void SplashScreen.preventAutoHideAsync();

function RootNavigator() {
  const { bootstrapping, isAuthenticated, isLocked } = useAuth();
  const segments = useSegments();
  const router = useRouter();

  useEffect(() => {
    if (!bootstrapping) {
      void SplashScreen.hideAsync();
    }
  }, [bootstrapping]);

  useEffect(() => {
    if (bootstrapping) return;

    const inAuthGroup = segments[0] === '(auth)';

    if (!isAuthenticated && !inAuthGroup) {
      router.replace('/(auth)/login');
    } else if (isAuthenticated && inAuthGroup) {
      router.replace('/(tabs)');
    }
  }, [bootstrapping, isAuthenticated, segments, router]);

  if (bootstrapping) {
    return (
      <View style={styles.splash}>
        <BrandMark size="lg" />
        <Text style={styles.splashTitle}>DuoFin</Text>
        <Text style={styles.splashSub}>Finanças Pessoais & do Casal</Text>
        <ActivityIndicator color={colors.cobalt} style={{ marginTop: 20 }} />
      </View>
    );
  }

  if (isAuthenticated && isLocked) {
    return <BiometricLockScreen />;
  }

  return (
    <>
      <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.canvas } }}>
        <Stack.Screen name="(auth)" />
        <Stack.Screen name="(tabs)" />
        <Stack.Screen name="recurring" options={{ presentation: 'card' }} />
        <Stack.Screen name="notifications" options={{ presentation: 'card' }} />
        <Stack.Screen name="profile" options={{ presentation: 'card' }} />
      </Stack>
      {isAuthenticated && <TransactionSheetModal />}
    </>
  );
}

export default function RootLayout() {
  return (
    <GestureHandlerRootView style={{ flex: 1 }}>
      <SafeAreaProvider>
        <ErrorBoundary>
          <AuthProvider>
            <StatusBar style="dark" />
            <RootNavigator />
          </AuthProvider>
        </ErrorBoundary>
      </SafeAreaProvider>
    </GestureHandlerRootView>
  );
}

const styles = StyleSheet.create({
  splash: {
    flex: 1,
    backgroundColor: colors.canvas,
    alignItems: 'center',
    justifyContent: 'center',
  },
  splashTitle: {
    fontSize: 24,
    fontWeight: '800',
    color: colors.text,
    marginTop: 14,
  },
  splashSub: {
    fontSize: 12,
    fontWeight: '600',
    color: colors.textMuted,
    marginTop: 4,
  },
});

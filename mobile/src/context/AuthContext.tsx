import * as Haptics from 'expo-haptics';
import * as LocalAuthentication from 'expo-local-authentication';
import * as SecureStore from 'expo-secure-store';
import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { apiRequest, setApiToken, setUnauthorizedHandler } from '../api/client';
import {
  isAndroidFcmConfigured,
  registerForNativePushNotifications,
} from '../services/push';
import { AccountDto, CategoryDto, UserDto, WorkspaceDto } from '../types';

const TOKEN_KEY = 'duofin_auth_token';
const BIOMETRIC_KEY = 'duofin_biometric_enabled';
const PRIVACY_KEY = 'duofin_privacy_mode';
const PUSH_TOKEN_KEY = 'duofin_expo_push_token';

interface AuthContextValue {
  bootstrapping: boolean;
  isAuthenticated: boolean;
  isLocked: boolean;
  user: UserDto | null;
  workspace: WorkspaceDto | null;
  accounts: AccountDto[];
  categories: CategoryDto[];
  unreadNotifications: number;
  privacyMode: boolean;
  biometricSupported: boolean;
  biometricEnabled: boolean;
  pushToken: string | null;
  refreshVersion: number;
  txModalVisible: boolean;
  setTxModalVisible: (visible: boolean) => void;
  setAccounts: (items: AccountDto[]) => void;
  setCategories: (items: CategoryDto[]) => void;
  setUnreadNotifications: (count: number) => void;
  bumpRefresh: () => void;
  login: (email: string, password: string) => Promise<void>;
  register: (payload: {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    workspace_mode: 'solo' | 'couple';
  }) => Promise<void>;
  logout: () => Promise<void>;
  refreshProfile: () => Promise<void>;
  togglePrivacy: () => Promise<void>;
  setBiometricPreference: (enabled: boolean) => Promise<boolean>;
  unlockWithBiometrics: () => Promise<boolean>;
  enablePushNotifications: () => Promise<{ ok: boolean; message: string }>;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [bootstrapping, setBootstrapping] = useState(true);
  const [user, setUser] = useState<UserDto | null>(null);
  const [workspace, setWorkspace] = useState<WorkspaceDto | null>(null);
  const [accounts, setAccounts] = useState<AccountDto[]>([]);
  const [categories, setCategories] = useState<CategoryDto[]>([]);
  const [unreadNotifications, setUnreadNotifications] = useState(0);
  const [privacyMode, setPrivacyMode] = useState(false);
  const [biometricSupported, setBiometricSupported] = useState(false);
  const [biometricEnabled, setBiometricEnabled] = useState(false);
  const [isLocked, setIsLocked] = useState(false);
  const [pushToken, setPushToken] = useState<string | null>(null);
  const [refreshVersion, setRefreshVersion] = useState(0);
  const [txModalVisible, setTxModalVisible] = useState(false);

  const bumpRefresh = useCallback(() => {
    setRefreshVersion((v) => v + 1);
  }, []);

  const clearSession = useCallback(async () => {
    setApiToken(null);
    await SecureStore.deleteItemAsync(TOKEN_KEY).catch(() => {});
    setUser(null);
    setWorkspace(null);
    setAccounts([]);
    setCategories([]);
    setUnreadNotifications(0);
    setIsLocked(false);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(() => {
      void clearSession();
    });
    return () => setUnauthorizedHandler(null);
  }, [clearSession]);

  const refreshProfile = useCallback(async () => {
    const data = await apiRequest<{
      user: UserDto;
      workspace: WorkspaceDto;
      unread_notifications: number;
    }>('/auth/me');
    setUser(data.user);
    setWorkspace(data.workspace);
    setUnreadNotifications(data.unread_notifications ?? 0);
  }, []);

  const unlockWithBiometrics = useCallback(async (): Promise<boolean> => {
    try {
      const result = await LocalAuthentication.authenticateAsync({
        promptMessage: 'Desbloquear DuoFin',
        cancelLabel: 'Usar senha',
        fallbackLabel: 'Usar PIN do aparelho',
        disableDeviceFallback: false,
      });

      if (result.success) {
        await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
        setIsLocked(false);
        return true;
      }

      return false;
    } catch {
      return false;
    }
  }, []);

  const enablePushNotifications = useCallback(async (): Promise<{
    ok: boolean;
    message: string;
  }> => {
    const result = await registerForNativePushNotifications();
    if (result.token) {
      setPushToken(result.token);
      await SecureStore.setItemAsync(PUSH_TOKEN_KEY, result.token).catch(() => {});
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      return { ok: true, message: 'Notificações nativas ativadas neste aparelho.' };
    }
    return {
      ok: false,
      message: result.error || 'Não foi possível ativar as notificações.',
    };
  }, []);

  useEffect(() => {
    let active = true;

    async function bootstrap() {
      try {
        const [hasHardware, isEnrolled, savedPrivacy, savedBiometric, savedToken, savedPush] =
          await Promise.all([
            LocalAuthentication.hasHardwareAsync().catch(() => false),
            LocalAuthentication.isEnrolledAsync().catch(() => false),
            SecureStore.getItemAsync(PRIVACY_KEY).catch(() => null),
            SecureStore.getItemAsync(BIOMETRIC_KEY).catch(() => null),
            SecureStore.getItemAsync(TOKEN_KEY).catch(() => null),
            SecureStore.getItemAsync(PUSH_TOKEN_KEY).catch(() => null),
          ]);

        if (!active) return;

        const bioAvailable = Boolean(hasHardware && isEnrolled);
        setBiometricSupported(bioAvailable);
        setPrivacyMode(savedPrivacy === '1');
        setPushToken(savedPush);

        const bioOn = bioAvailable && savedBiometric === '1';
        setBiometricEnabled(bioOn);

        if (savedToken) {
          setApiToken(savedToken);
          try {
            await refreshProfile();
            if (bioOn && active) {
              setIsLocked(true);
            }
          } catch {
            await clearSession();
          }
        }
      } finally {
        if (active) {
          setBootstrapping(false);
        }
      }
    }

    void bootstrap();

    return () => {
      active = false;
    };
  }, [clearSession, refreshProfile]);

  const login = useCallback(async (email: string, password: string) => {
    const data = await apiRequest<{
      token: string;
      user: UserDto;
      workspace: WorkspaceDto;
      unread_notifications: number;
    }>('/auth/login', {
      method: 'POST',
      body: { email, password, device_name: 'DuoFin Mobile' },
    });

    setApiToken(data.token);
    await SecureStore.setItemAsync(TOKEN_KEY, data.token);
    setUser(data.user);
    setWorkspace(data.workspace);
    setUnreadNotifications(data.unread_notifications ?? 0);
    setIsLocked(false);

    // Opportunistically register native push token in background when FCM is configured
    if (isAndroidFcmConfigured()) {
      void registerForNativePushNotifications().then((res) => {
        if (res.token) {
          setPushToken(res.token);
          void SecureStore.setItemAsync(PUSH_TOKEN_KEY, res.token).catch(() => {});
        }
      });
    }
  }, []);

  const register = useCallback(
    async (payload: {
      name: string;
      email: string;
      password: string;
      password_confirmation: string;
      workspace_mode: 'solo' | 'couple';
    }) => {
      const data = await apiRequest<{
        token: string;
        user: UserDto;
        workspace: WorkspaceDto;
        unread_notifications: number;
      }>('/auth/register', {
        method: 'POST',
        body: { ...payload, device_name: 'DuoFin Mobile' },
      });

      setApiToken(data.token);
      await SecureStore.setItemAsync(TOKEN_KEY, data.token);
      setUser(data.user);
      setWorkspace(data.workspace);
      setUnreadNotifications(data.unread_notifications ?? 0);
      setIsLocked(false);
    },
    []
  );

  const logout = useCallback(async () => {
    try {
      await apiRequest('/auth/logout', {
        method: 'POST',
        body: pushToken ? { device_token: pushToken } : {},
      });
    } catch {
      // Clear local session even if offline
    }
    await clearSession();
  }, [clearSession, pushToken]);

  const togglePrivacy = useCallback(async () => {
    const next = !privacyMode;
    setPrivacyMode(next);
    await SecureStore.setItemAsync(PRIVACY_KEY, next ? '1' : '0').catch(() => {});
    await Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light);
  }, [privacyMode]);

  const setBiometricPreference = useCallback(
    async (enabled: boolean): Promise<boolean> => {
      if (enabled) {
        const result = await LocalAuthentication.authenticateAsync({
          promptMessage: 'Confirmar biometria para o DuoFin',
          cancelLabel: 'Cancelar',
        });
        if (!result.success) {
          return false;
        }
      }

      setBiometricEnabled(enabled);
      await SecureStore.setItemAsync(BIOMETRIC_KEY, enabled ? '1' : '0').catch(() => {});
      await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
      return true;
    },
    []
  );

  return (
    <AuthContext.Provider
      value={{
        bootstrapping,
        isAuthenticated: Boolean(user),
        isLocked,
        user,
        workspace,
        accounts,
        categories,
        unreadNotifications,
        privacyMode,
        biometricSupported,
        biometricEnabled,
        pushToken,
        refreshVersion,
        txModalVisible,
        setTxModalVisible,
        setAccounts,
        setCategories,
        setUnreadNotifications,
        bumpRefresh,
        login,
        register,
        logout,
        refreshProfile,
        togglePrivacy,
        setBiometricPreference,
        unlockWithBiometrics,
        enablePushNotifications,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return ctx;
}

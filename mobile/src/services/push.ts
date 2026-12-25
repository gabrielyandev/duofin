import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';
import { apiRequest } from '../api/client';

Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowBanner: true,
    shouldShowList: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

export async function configureAndroidNotificationChannel(): Promise<void> {
  if (Platform.OS !== 'android') {
    return;
  }

  await Notifications.setNotificationChannelAsync('duofin-alerts', {
    name: 'Alertas do DuoFin',
    description: 'Lançamentos do casal, contas pagas e lembretes de vencimento',
    importance: Notifications.AndroidImportance.MAX,
    vibrationPattern: [0, 180, 90, 180],
    lightColor: '#2563EB',
    sound: 'default',
  });
}

export async function registerForNativePushNotifications(): Promise<{
  token: string | null;
  error?: string;
}> {
  if (!Device.isDevice) {
    return {
      token: null,
      error: 'Notificações push nativas exigem um aparelho físico (não funcionam em emulador).',
    };
  }

  await configureAndroidNotificationChannel();

  const existing = await Notifications.getPermissionsAsync();
  let finalStatus = existing.status;

  if (finalStatus !== 'granted') {
    const requested = await Notifications.requestPermissionsAsync();
    finalStatus = requested.status;
  }

  if (finalStatus !== 'granted') {
    return {
      token: null,
      error: 'Permissão de notificações recusada. Ative nas configurações do aparelho.',
    };
  }

  const projectId =
    Constants.expoConfig?.extra?.eas?.projectId ?? Constants.easConfig?.projectId ?? undefined;

  try {
    const tokenResponse = await Notifications.getExpoPushTokenAsync(
      projectId ? { projectId } : undefined
    );
    const expoPushToken = tokenResponse.data;

    await apiRequest('/device-tokens', {
      method: 'POST',
      body: {
        token: expoPushToken,
        platform: Platform.OS === 'ios' ? 'ios' : 'android',
        device_name: Device.modelName || Device.deviceName || 'Smartphone',
      },
    });

    return { token: expoPushToken };
  } catch (err) {
    return {
      token: null,
      error:
        err instanceof Error
          ? err.message
          : 'Não foi possível registrar o token push neste aparelho.',
    };
  }
}

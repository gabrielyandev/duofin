import React from 'react';
import { Image, StyleSheet, Text, View } from 'react-native';
import { colors } from '../theme';

interface UserAvatarProps {
  avatarUrl?: string | null;
  initials: string;
  size?: number;
  tone?: 'cobalt' | 'teal' | 'dark';
}

const TONE_BG = {
  cobalt: colors.cobalt,
  teal: colors.teal,
  dark: colors.text,
};

export function UserAvatar({
  avatarUrl,
  initials,
  size = 36,
  tone = 'cobalt',
}: UserAvatarProps) {
  if (avatarUrl) {
    return (
      <Image
        source={{ uri: avatarUrl }}
        style={[
          styles.image,
          { width: size, height: size, borderRadius: size / 2 },
        ]}
      />
    );
  }

  return (
    <View
      style={[
        styles.fallback,
        {
          width: size,
          height: size,
          borderRadius: size / 2,
          backgroundColor: TONE_BG[tone],
        },
      ]}
    >
      <Text style={[styles.text, { fontSize: Math.max(11, Math.round(size * 0.36)) }]}>
        {initials}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  image: {
    backgroundColor: '#E2E8F0',
  },
  fallback: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  text: {
    color: colors.white,
    fontWeight: '800',
  },
});

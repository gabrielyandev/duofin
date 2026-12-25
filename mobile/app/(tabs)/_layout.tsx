import * as Haptics from 'expo-haptics';
import { Tabs } from 'expo-router';
import {
  ArrowLeftRight,
  Landmark,
  LayoutGrid,
  Plus,
  SlidersHorizontal,
  Tag,
  UsersRound,
} from 'lucide-react-native';
import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useAuth } from '../../src/context/AuthContext';
import { colors, radii, shadows } from '../../src/theme';

interface DockTabBarProps {
  state: {
    index: number;
    routes: Array<{ key: string; name: string }>;
  };
  navigateToTab?: (routeKey: string) => void;
  navigation?: {
    navigate: (name: string) => void;
  };
}

function FloatingDockTabBar({ state, navigateToTab, navigation }: DockTabBarProps) {
  const insets = useSafeAreaInsets();
  const { workspace, setTxModalVisible } = useAuth();
  const isSolo = workspace?.is_solo ?? false;

  const items = [
    { name: 'index', label: 'Início', Icon: LayoutGrid },
    { name: 'transactions', label: 'Extrato', Icon: ArrowLeftRight },
    { name: 'accounts', label: 'Contas', Icon: Landmark },
    { name: 'categories', label: 'Categ.', Icon: Tag },
    {
      name: 'workspace',
      label: isSolo ? 'Espaço' : 'Casal',
      Icon: isSolo ? SlidersHorizontal : UsersRound,
    },
  ];

  return (
    <View
      pointerEvents="box-none"
      style={[
        styles.dockWrap,
        { paddingBottom: Math.max(14, insets.bottom + 8) },
      ]}
    >
      <View style={styles.dockRow}>
        {/* Floating Pill Dock */}
        <View style={styles.pill}>
          {items.map((item) => {
            const routeIndex = state.routes.findIndex((r) => r.name === item.name);
            if (routeIndex === -1) return null;
            const route = state.routes[routeIndex];
            const focused = state.index === routeIndex;
            const IconComponent = item.Icon;

            return (
              <Pressable
                key={item.name}
                onPress={() => {
                  if (!focused) {
                    void Haptics.selectionAsync();
                    if (navigateToTab) {
                      navigateToTab(route.key);
                    } else {
                      navigation?.navigate(item.name);
                    }
                  }
                }}
                style={[styles.tabBtn, focused && styles.tabBtnActive]}
                accessibilityRole="tab"
                accessibilityState={{ selected: focused }}
                accessibilityLabel={item.label}
              >
                <IconComponent
                  size={19}
                  color={focused ? colors.cobalt : colors.textMuted}
                  strokeWidth={focused ? 2.4 : 2}
                />
                {focused && <Text style={styles.tabLabel}>{item.label}</Text>}
              </Pressable>
            );
          })}
        </View>

        {/* Detached Cobalt Action Orb (+) */}
        <Pressable
          onPress={() => {
            void Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Medium);
            setTxModalVisible(true);
          }}
          style={({ pressed }) => [styles.fab, pressed && { transform: [{ scale: 0.93 }] }]}
          accessibilityRole="button"
          accessibilityLabel="Novo lançamento"
        >
          <Plus size={25} color="#FFFFFF" strokeWidth={2.6} />
        </Pressable>
      </View>
    </View>
  );
}

export default function TabsLayout() {
  return (
    <Tabs
      tabBar={(props) => <FloatingDockTabBar {...props} />}
      screenOptions={{
        headerShown: false,
        animation: 'none',
        sceneStyle: { backgroundColor: colors.canvas },
      }}
    >
      <Tabs.Screen name="index" />
      <Tabs.Screen name="transactions" />
      <Tabs.Screen name="accounts" />
      <Tabs.Screen name="categories" />
      <Tabs.Screen name="workspace" />
    </Tabs>
  );
}

const styles = StyleSheet.create({
  dockWrap: {
    position: 'absolute',
    left: 0,
    right: 0,
    bottom: 0,
    paddingHorizontal: 14,
  },
  dockRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 10,
  },
  pill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.96)',
    borderRadius: radii.pill,
    padding: 6,
    gap: 3,
    borderWidth: 1,
    borderColor: 'rgba(15, 23, 42, 0.08)',
    ...shadows.dock,
  },
  tabBtn: {
    minWidth: 46,
    minHeight: 44,
    paddingHorizontal: 11,
    borderRadius: radii.pill,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  tabBtnActive: {
    backgroundColor: colors.cobaltSoft,
    paddingHorizontal: 14,
  },
  tabLabel: {
    fontSize: 12,
    fontWeight: '800',
    color: colors.cobalt,
  },
  fab: {
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: colors.cobalt,
    alignItems: 'center',
    justifyContent: 'center',
    ...shadows.fab,
  },
});

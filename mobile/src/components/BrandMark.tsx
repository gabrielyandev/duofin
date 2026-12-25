import React from 'react';
import { StyleSheet, View } from 'react-native';
import Svg, { Circle } from 'react-native-svg';
import { colors } from '../theme';

interface BrandMarkProps {
  size?: 'sm' | 'md' | 'lg';
}

const SIZE_MAP = {
  sm: { box: 34, radius: 10 },
  md: { box: 44, radius: 13 },
  lg: { box: 64, radius: 20 },
};

export function BrandMark({ size = 'md' }: BrandMarkProps) {
  const dims = SIZE_MAP[size];

  return (
    <View
      style={[
        styles.container,
        {
          width: dims.box,
          height: dims.box,
          borderRadius: dims.radius,
        },
      ]}
    >
      <Svg viewBox="0 0 28 28" width={dims.box * 0.64} height={dims.box * 0.64} fill="none">
        <Circle cx={10.75} cy={14} r={6} stroke="#FFFFFF" strokeWidth={2.2} />
        <Circle cx={17.25} cy={14} r={6} stroke="#FFFFFF" strokeWidth={2.2} strokeOpacity={0.6} />
        <Circle cx={14} cy={14} r={1.6} fill="#FFFFFF" />
      </Svg>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    backgroundColor: colors.cobalt,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: colors.cobalt,
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.25,
    shadowRadius: 12,
    elevation: 4,
  },
});

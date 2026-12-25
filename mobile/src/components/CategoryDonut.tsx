import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import Svg, { Circle } from 'react-native-svg';
import { colors } from '../theme';

interface Segment {
  name: string;
  color: string;
  percentage: number;
  formatted_total: string;
}

interface CategoryDonutProps {
  segments: Segment[];
  centerLabel: string;
  centerValue: string;
  privacyMode?: boolean;
}

export function CategoryDonut({
  segments,
  centerLabel,
  centerValue,
  privacyMode = false,
}: CategoryDonutProps) {
  const size = 144;
  const strokeWidth = 14;
  const radius = (size - strokeWidth) / 2;
  const circumference = 2 * Math.PI * radius;

  let cumulativePercent = 0;

  return (
    <View style={styles.wrapper}>
      <Svg width={size} height={size} viewBox={`0 0 ${size} ${size}`}>
        <Circle
          cx={size / 2}
          cy={size / 2}
          r={radius}
          fill="none"
          stroke="#EEF0F4"
          strokeWidth={strokeWidth}
        />
        {segments.map((seg, idx) => {
          const pct = Math.max(0, seg.percentage) / 100;
          const dashLength = pct * circumference;
          const dashOffset = -cumulativePercent * circumference;
          cumulativePercent += pct;

          return (
            <Circle
              key={`${seg.name}-${idx}`}
              cx={size / 2}
              cy={size / 2}
              r={radius}
              fill="none"
              stroke={seg.color || colors.cobalt}
              strokeWidth={strokeWidth}
              strokeDasharray={`${dashLength} ${circumference}`}
              strokeDashoffset={dashOffset}
              strokeLinecap="butt"
              rotation={-90}
              origin={`${size / 2}, ${size / 2}`}
            />
          );
        })}
      </Svg>

      <View style={styles.center}>
        <Text style={styles.centerLabel}>{centerLabel}</Text>
        <Text style={styles.centerValue} numberOfLines={1}>
          {privacyMode ? '•••••' : centerValue}
        </Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: {
    width: 144,
    height: 144,
    alignItems: 'center',
    justifyContent: 'center',
  },
  center: {
    position: 'absolute',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 14,
  },
  centerLabel: {
    fontSize: 10,
    fontWeight: '700',
    color: colors.textMuted,
    textTransform: 'uppercase',
  },
  centerValue: {
    fontSize: 13,
    fontWeight: '800',
    color: colors.text,
    marginTop: 2,
    fontVariant: ['tabular-nums'],
  },
});

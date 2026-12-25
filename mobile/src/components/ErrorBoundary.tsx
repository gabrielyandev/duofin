import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { colors, radii } from '../theme';

interface ErrorBoundaryState {
  hasError: boolean;
  errorMessage: string;
}

export class ErrorBoundary extends React.Component<
  { children: React.ReactNode },
  ErrorBoundaryState
> {
  constructor(props: { children: React.ReactNode }) {
    super(props);
    this.state = { hasError: false, errorMessage: '' };
  }

  static getDerivedStateFromError(error: Error): ErrorBoundaryState {
    return {
      hasError: true,
      errorMessage: error?.message || 'Erro inesperado ao renderizar a tela.',
    };
  }

  componentDidCatch(error: Error): void {
    // Kept intentionally quiet in production; state surfaces recovery UI
    if (__DEV__) {
      console.error('DuoFin ErrorBoundary caught:', error);
    }
  }

  handleReset = () => {
    this.setState({ hasError: false, errorMessage: '' });
  };

  render() {
    if (this.state.hasError) {
      return (
        <View style={styles.root}>
          <View style={styles.card}>
            <Text style={styles.title}>Algo saiu do esperado</Text>
            <Text style={styles.sub}>
              Ocorreu um problema ao exibir esta tela. Toque abaixo para recarregar sem perder sua
              sessão.
            </Text>
            {this.state.errorMessage ? (
              <Text style={styles.detail} numberOfLines={3}>
                {this.state.errorMessage}
              </Text>
            ) : null}
            <Pressable onPress={this.handleReset} style={styles.btn}>
              <Text style={styles.btnText}>Tentar novamente</Text>
            </Pressable>
          </View>
        </View>
      );
    }

    return this.props.children;
  }
}

const styles = StyleSheet.create({
  root: {
    flex: 1,
    backgroundColor: colors.canvas,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
  },
  card: {
    width: '100%',
    backgroundColor: colors.white,
    borderRadius: radii.lg,
    padding: 24,
    borderWidth: 1,
    borderColor: colors.border,
    gap: 12,
  },
  title: {
    fontSize: 18,
    fontWeight: '800',
    color: colors.text,
  },
  sub: {
    fontSize: 13,
    lineHeight: 19,
    color: colors.textSecondary,
  },
  detail: {
    fontSize: 11,
    color: colors.textMuted,
    backgroundColor: colors.surfaceSubtle,
    padding: 10,
    borderRadius: 10,
  },
  btn: {
    marginTop: 4,
    minHeight: 46,
    borderRadius: radii.md,
    backgroundColor: colors.cobalt,
    alignItems: 'center',
    justifyContent: 'center',
  },
  btnText: {
    fontSize: 14,
    fontWeight: '800',
    color: colors.white,
  },
});

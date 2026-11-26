import React, { useEffect } from 'react';
import { ActivityIndicator, StyleSheet, View } from 'react-native';
import { Tabs, useRouter, useSegments } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../../src/_context/AuthContext';
import { canAccessMobilePage, getRolePages } from '../../src/utils/roleAccess';

export default function DashboardLayout() {
  const { user, isLoading } = useAuth();
  const router = useRouter();
  const segments = useSegments();
  const activePage = segments[segments.length - 1] || 'index';
  const role = user?.role || user?.role_name;
  const pages = getRolePages(role);

  useEffect(() => {
    if (!isLoading && !user) {
      router.replace('/(auth)/login');
    } else if (!isLoading && user && !canAccessMobilePage(role, activePage)) {
      router.replace('/(dashboard)');
    }
  }, [activePage, isLoading, role, router, user]);

  if (isLoading || !user) {
    return (
      <View style={styles.loading}>
        <ActivityIndicator size="large" color="#1A237E" />
      </View>
    );
  }

  return (
    <Tabs
      screenOptions={{
        tabBarActiveTintColor: '#1A237E',
        tabBarInactiveTintColor: '#999',
        headerShown: true,
        headerStyle: {
          backgroundColor: '#1A237E',
        },
        headerTintColor: '#fff',
        headerTitleStyle: {
          fontWeight: 'bold',
        },
      }}
    >
      {['index', 'orders', 'patients', 'tests', 'results', 'verify-results', 'view-results', 'users', 'settings', 'invoices', 'reports', 'profile'].map((name) => {
        const page = name === 'profile'
          ? { label: 'Profile', icon: 'person' }
          : pages.find((item) => item.name === name);

        return (
          <Tabs.Screen
            key={name}
            name={name}
            options={{
              href: page ? undefined : null,
              title: page?.label || name,
              tabBarIcon: ({ color, size }) => (
                <Ionicons name={page?.icon || 'ellipse'} size={size} color={color} />
              ),
            }}
          />
        );
      })}
    </Tabs>
  );
}

const styles = StyleSheet.create({
  loading: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
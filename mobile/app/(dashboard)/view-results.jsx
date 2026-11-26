import React, { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Alert, FlatList, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { fetchDoctorResults } from '../../src/utils/api';
import { formatDate } from '../../src/utils/helpers';

export default function ViewResultsScreen() {
  const [results, setResults] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadResults = useCallback(async () => {
    try {
      const response = await fetchDoctorResults();
      if (!response.success) {
        throw new Error(response.message || 'Failed to load verified results');
      }
      setResults(response.data);
    } catch (error) {
      Alert.alert('Unable to load results', error.message);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadResults();
  }, [loadResults]);

  if (loading) {
    return <View style={styles.center}><ActivityIndicator size="large" color="#1A237E" /></View>;
  }

  return (
    <FlatList
      style={styles.container}
      contentContainerStyle={styles.list}
      data={results}
      keyExtractor={(item) => String(item.result_id)}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); loadResults(); }} />}
      ListHeaderComponent={<Text style={styles.title}>Authorized patient results</Text>}
      ListEmptyComponent={<Text style={styles.empty}>No verified results are available for your orders.</Text>}
      renderItem={({ item }) => (
        <View style={styles.card}>
          <Text style={styles.patient}>{item.patient_name}</Text>
          <Text style={styles.test}>{item.test_name} · Order #{item.order_id}</Text>
          <Text style={styles.value}>
            {item.result_value} {item.unit || ''}
          </Text>
          <Text style={styles.range}>
            Reference: {item.normal_range_min ?? '—'}–{item.normal_range_max ?? '—'} {item.unit || ''}
          </Text>
          {Boolean(Number(item.is_abnormal)) && <Text style={styles.abnormal}>Outside reference range</Text>}
          <Text style={styles.date}>Authorized {formatDate(item.verified_at)}</Text>
        </View>
      )}
    />
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#F5F6FA' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  list: { padding: 16, flexGrow: 1 },
  title: { color: '#1F2937', fontSize: 22, fontWeight: '700', marginBottom: 14 },
  card: { backgroundColor: '#fff', borderRadius: 14, marginBottom: 12, padding: 16 },
  patient: { color: '#1F2937', fontSize: 17, fontWeight: '700' },
  test: { color: '#475569', marginTop: 7 },
  value: { color: '#1A237E', fontSize: 24, fontWeight: '700', marginTop: 12 },
  range: { color: '#64748B', marginTop: 4 },
  abnormal: { color: '#B91C1C', fontWeight: '700', marginTop: 8 },
  date: { color: '#64748B', fontSize: 12, marginTop: 8 },
  empty: { color: '#64748B', marginTop: 30, textAlign: 'center' },
});

import React, { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Alert, FlatList, RefreshControl, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { fetchPendingVerification, verifyResult } from '../../src/utils/api';
import { formatDate } from '../../src/utils/helpers';

export default function VerifyResultsScreen() {
  const [results, setResults] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [verifyingId, setVerifyingId] = useState(null);

  const loadResults = useCallback(async () => {
    try {
      const response = await fetchPendingVerification();
      if (!response.success) {
        throw new Error(response.message || 'Failed to load pending results');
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

  const handleVerify = async (resultId) => {
    setVerifyingId(resultId);
    try {
      const response = await verifyResult(resultId);
      if (!response.success) {
        throw new Error(response.message || 'Failed to verify result');
      }
      setResults((current) => current.filter((result) => result.result_id !== resultId));
    } catch (error) {
      Alert.alert('Verification failed', error.message);
    } finally {
      setVerifyingId(null);
    }
  };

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
      ListHeaderComponent={<Text style={styles.title}>Results awaiting authorization</Text>}
      ListEmptyComponent={<Text style={styles.empty}>No results are waiting for verification.</Text>}
      renderItem={({ item }) => (
        <View style={styles.card}>
          <View style={styles.heading}>
            <Text style={styles.patient}>{item.patient_name}</Text>
            {Boolean(Number(item.is_abnormal)) && <Text style={styles.critical}>ABNORMAL</Text>}
          </View>
          <Text style={styles.test}>{item.test_name} · Order #{item.order_id}</Text>
          <Text style={styles.value}>
            {item.result_value} {item.unit || ''}
          </Text>
          <Text style={styles.range}>
            Reference: {item.normal_range_min ?? '—'}–{item.normal_range_max ?? '—'} {item.unit || ''}
          </Text>
          <Text style={styles.date}>Entered {formatDate(item.entered_at)}</Text>
          <TouchableOpacity
            style={styles.button}
            disabled={verifyingId === item.result_id}
            onPress={() => handleVerify(item.result_id)}
          >
            {verifyingId === item.result_id
              ? <ActivityIndicator color="#fff" />
              : <><Ionicons name="checkmark-circle" size={18} color="#fff" /><Text style={styles.buttonText}>Authorize result</Text></>}
          </TouchableOpacity>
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
  heading: { alignItems: 'center', flexDirection: 'row', justifyContent: 'space-between' },
  patient: { color: '#1F2937', fontSize: 17, fontWeight: '700' },
  critical: { color: '#B91C1C', fontSize: 11, fontWeight: '800' },
  test: { color: '#475569', marginTop: 7 },
  value: { color: '#1A237E', fontSize: 24, fontWeight: '700', marginTop: 12 },
  range: { color: '#64748B', marginTop: 4 },
  date: { color: '#64748B', fontSize: 12, marginTop: 8 },
  button: { alignItems: 'center', backgroundColor: '#1A237E', borderRadius: 10, flexDirection: 'row', gap: 8, justifyContent: 'center', marginTop: 14, padding: 12 },
  buttonText: { color: '#fff', fontWeight: '700' },
  empty: { color: '#64748B', marginTop: 30, textAlign: 'center' },
});

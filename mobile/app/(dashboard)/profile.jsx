import React, { useState } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  ScrollView,
  Alert,
  TextInput,
} from 'react-native';
import { useAuth } from '../../src/context/AuthContext';
import { Ionicons } from '@expo/vector-icons';
import { updateUserProfile } from '../../src/utils/api';

export default function ProfileScreen() {
  const { user, logout } = useAuth();
  const [editing, setEditing] = useState(false);
  const [name, setName] = useState(user?.name || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [password, setPassword] = useState('');

  const handleSave = async () => {
    if (!name.trim()) {
      Alert.alert('Error', 'Name is required');
      return;
    }
    try {
      const response = await updateUserProfile({ name: name.trim(), phone: phone.trim(), password });
      if (response.success) {
        Alert.alert('Success', response.message);
        setPassword('');
        setEditing(false);
      } else {
        Alert.alert('Error', response.message);
      }
    } catch (error) {
      Alert.alert('Error', error.message || 'Failed to update profile');
    }
  };

  const handleLogout = () => {
    Alert.alert(
      'Logout',
      'Are you sure you want to logout?',
      [
        { text: 'Cancel', style: 'cancel' },
        { text: 'Logout', style: 'destructive', onPress: logout },
      ]
    );
  };

  const ProfileItem = ({ icon, label, value }) => (
    <View style={styles.profileItem}>
      <Ionicons name={icon} size={24} color="#1A237E" />
      <View style={styles.profileItemContent}>
        <Text style={styles.profileItemLabel}>{label}</Text>
        <Text style={styles.profileItemValue}>{value || 'N/A'}</Text>
      </View>
    </View>
  );

  return (
    <ScrollView style={styles.container}>
      <View style={styles.header}>
        <View style={styles.avatar}>
          <Text style={styles.avatarText}>{user?.name?.charAt(0) || 'U'}</Text>
        </View>
        <Text style={styles.userName}>{user?.name || 'User'}</Text>
        <Text style={styles.userRole}>{user?.role || 'Staff'}</Text>
      </View>

      <View style={styles.profileSection}>
        <Text style={styles.sectionTitle}>Personal Information</Text>
        {editing ? (
          <>
            <TextInput style={styles.input} value={name} onChangeText={setName} placeholder="Name" />
            <TextInput style={styles.input} value={phone} onChangeText={setPhone} placeholder="Phone" keyboardType="phone-pad" />
            <TextInput style={styles.input} value={password} onChangeText={setPassword} placeholder="New password (optional)" secureTextEntry />
          </>
        ) : (
          <>
            <ProfileItem icon="mail" label="Email" value={user?.email} />
            <ProfileItem icon="business" label="Department" value={user?.department_name || 'Not assigned'} />
            <ProfileItem icon="calendar" label="Joined" value={user?.created_at ? new Date(user.created_at).toLocaleDateString() : 'N/A'} />
            <ProfileItem icon="shield-checkmark" label="Status" value={user?.is_active ? 'Active' : 'Inactive'} />
            <ProfileItem icon="call" label="Phone" value={user?.phone} />
          </>
        )}
        <TouchableOpacity style={styles.editButton} onPress={() => editing ? handleSave() : setEditing(true)}>
          <Text style={styles.editButtonText}>{editing ? 'Save Changes' : 'Edit Profile'}</Text>
        </TouchableOpacity>
      </View>

      <View style={styles.profileSection}>
        <Text style={styles.sectionTitle}>System Information</Text>
        <ProfileItem icon="phone-portrait" label="App Version" value="1.0.0" />
        <ProfileItem icon="server" label="SDK Version" value="54" />
      </View>

      <TouchableOpacity style={styles.logoutButton} onPress={handleLogout}>
        <Ionicons name="log-out" size={24} color="#DC3545" />
        <Text style={styles.logoutButtonText}>Logout</Text>
      </TouchableOpacity>

      <View style={styles.footer}>
        <Text style={styles.footerText}>Hospital Lab Management System</Text>
        <Text style={styles.footerText}>© 2024 All rights reserved</Text>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#F5F6FA',
  },
  input: {
    borderWidth: 1,
    borderColor: '#DDD',
    borderRadius: 8,
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginBottom: 10,
  },
  editButton: {
    marginTop: 16,
    backgroundColor: '#1A237E',
    borderRadius: 8,
    alignItems: 'center',
    paddingVertical: 12,
  },
  editButtonText: {
    color: '#FFF',
    fontWeight: 'bold',
  },
  header: {
    backgroundColor: '#1A237E',
    paddingTop: 60,
    paddingBottom: 40,
    alignItems: 'center',
  },
  avatar: {
    width: 80,
    height: 80,
    borderRadius: 40,
    backgroundColor: '#fff',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 12,
  },
  avatarText: {
    fontSize: 32,
    fontWeight: 'bold',
    color: '#1A237E',
  },
  userName: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#fff',
  },
  userRole: {
    fontSize: 16,
    color: '#fff',
    opacity: 0.8,
    marginTop: 4,
  },
  profileSection: {
    backgroundColor: '#fff',
    margin: 16,
    borderRadius: 12,
    padding: 16,
    elevation: 2,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
  },
  sectionTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#333',
    marginBottom: 16,
  },
  profileItem: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F6FA',
  },
  profileItemContent: {
    marginLeft: 16,
    flex: 1,
  },
  profileItemLabel: {
    fontSize: 12,
    color: '#999',
  },
  profileItemValue: {
    fontSize: 16,
    color: '#333',
    marginTop: 2,
  },
  logoutButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#fff',
    marginHorizontal: 16,
    marginTop: 8,
    padding: 16,
    borderRadius: 12,
    gap: 12,
    borderWidth: 1,
    borderColor: '#DC3545',
  },
  logoutButtonText: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#DC3545',
  },
  footer: {
    padding: 20,
    alignItems: 'center',
  },
  footerText: {
    fontSize: 12,
    color: '#999',
    marginTop: 4,
  },
});
import React, { useEffect, useState } from 'react';
import { View, StyleSheet, ScrollView, RefreshControl } from 'react-native';
import { Appbar, useTheme, Text } from 'react-native-paper';
import { authApi } from '../api/client';
import Widget from '../components/Widget';

const DashboardScreen = ({ navigation }) => {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const theme = useTheme();

  const loadDashboard = async () => {
    try {
      setLoading(true);
      const result = await authApi.dashboard();
      if (result.success) {
        setData(result.data);
      }
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadDashboard();
  }, []);

  return (
    <View style={styles.container}>
      <Appbar.Header style={{ backgroundColor: theme.colors.primary }}>
        <Appbar.Action icon="menu" onPress={() => navigation.openDrawer()} color="white" />
        <Appbar.Content title="Nexora Dashboard" subtitle={data?.business_name} color="white" />
        <Appbar.Action icon="sync" onPress={loadDashboard} color="white" />
      </Appbar.Header>

      <ScrollView 
        contentContainerStyle={styles.content}
        refreshControl={<RefreshControl refreshing={loading} onRefresh={loadDashboard} />}
      >
        {data && (
          <View style={styles.row}>
            <Widget 
              title="Vendas Hoje" 
              value={`R$ ${data.total_sales_today || '0.00'}`} 
              color={theme.colors.green}
            />
            {/* Add more widgets as they become available in API */}
            <Widget 
              title="Data" 
              value={data.date} 
              color={theme.colors.blue}
            />
          </View>
        )}
        
        <View style={styles.welcomeContainer}>
           <Text style={styles.welcomeText}>Bem-vindo, {data?.user_name}</Text>
        </View>

      </ScrollView>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f4f6f9',
  },
  content: {
    padding: 10,
  },
  row: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
  },
  welcomeContainer: {
      padding: 20,
      alignItems: 'center'
  },
  welcomeText: {
      fontSize: 18,
      color: '#555'
  }
});

export default DashboardScreen;

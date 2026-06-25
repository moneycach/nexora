import React from 'react';
import { StyleSheet } from 'react-native';
import { Surface, Text, useTheme } from 'react-native-paper';

const Widget = ({ title, value, icon, color }) => {
  const theme = useTheme();
  
  return (
    <Surface style={[styles.container, { borderTopColor: color || theme.colors.primary }]}>
      <Text style={styles.value}>{value}</Text>
      <Text style={styles.title}>{title}</Text>
    </Surface>
  );
};

const styles = StyleSheet.create({
  container: {
    padding: 15,
    margin: 10,
    elevation: 2,
    borderRadius: 4,
    borderTopWidth: 3,
    backgroundColor: 'white',
    flex: 1,
    minWidth: '40%',
  },
  value: {
    fontSize: 24,
    fontWeight: 'bold',
    marginBottom: 5,
  },
  title: {
    fontSize: 14,
    color: '#666',
  },
});

export default Widget;

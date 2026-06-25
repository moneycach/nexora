import React, { useEffect, useState } from 'react';
import { View, StyleSheet, FlatList, Image } from 'react-native';
import { Appbar, Card, Text, Badge, ActivityIndicator, useTheme, FAB } from 'react-native-paper';
import { productApi } from '../api/client';
import { database } from '../database';
import { Q } from '@nozbe/watermelondb';

const ProductListScreen = ({ navigation }) => {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const theme = useTheme();

  const loadProducts = async () => {
    setLoading(true);
    try {
      // First try to load from local DB
      const localProducts = await database.collections.get('products').query().fetch();
      if (localProducts.length > 0) {
        setProducts(localProducts);
      }
      
      // Then fetch from API and update
      const data = await productApi.list();
      if (data.data) {
         setProducts(data.data);
         // In a real scenario, we would sync these to the DB here or via SyncService
      }
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadProducts();
  }, []);

  const renderItem = ({ item }) => (
    <Card style={styles.card} onPress={() => navigation.navigate('ProductDetails', { productId: item.id, product: item })}>
      <Card.Content style={styles.cardContent}>
        <View style={styles.imageContainer}>
             {item.image ? (
                <Image source={{ uri: item.image }} style={styles.image} />
             ) : (
                <View style={[styles.image, styles.placeholder, { backgroundColor: theme.colors.primary }]} />
             )}
        </View>
        <View style={styles.infoContainer}>
            <Text style={styles.name}>{item.name}</Text>
            <Text style={styles.sku}>SKU: {item.sku}</Text>
            <View style={styles.row}>
                <Text style={styles.price}>R$ {item.selling_price || '0.00'}</Text>
                <Badge style={{ backgroundColor: theme.colors.green }}>{item.current_stock || 0} em estoque</Badge>
            </View>
        </View>
      </Card.Content>
    </Card>
  );

  return (
    <View style={styles.container}>
      <Appbar.Header style={{ backgroundColor: theme.colors.primary }}>
        <Appbar.Action icon="menu" onPress={() => navigation.openDrawer()} color="white" />
        <Appbar.Content title="Produtos" color="white" />
        <Appbar.Action icon="magnify" onPress={() => {}} color="white" />
      </Appbar.Header>

      {loading && products.length === 0 ? (
        <View style={styles.loading}>
            <ActivityIndicator size="large" color={theme.colors.primary} />
        </View>
      ) : (
        <FlatList
            data={products}
            renderItem={renderItem}
            keyExtractor={(item) => item.id?.toString() || Math.random().toString()}
            contentContainerStyle={styles.list}
            refreshing={loading}
            onRefresh={loadProducts}
        />
      )}
      
      <FAB
        style={[styles.fab, { backgroundColor: theme.colors.accent }]}
        icon="plus"
        onPress={() => console.log('Add Product')}
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f4f6f9',
  },
  list: {
    padding: 10,
  },
  card: {
    marginBottom: 10,
    elevation: 2,
  },
  cardContent: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  imageContainer: {
    marginRight: 15,
  },
  image: {
    width: 60,
    height: 60,
    borderRadius: 4,
  },
  placeholder: {
    opacity: 0.3,
  },
  infoContainer: {
    flex: 1,
  },
  name: {
    fontSize: 16,
    fontWeight: 'bold',
    marginBottom: 4,
  },
  sku: {
    fontSize: 12,
    color: '#888',
    marginBottom: 4,
  },
  row: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  price: {
    fontSize: 16,
    fontWeight: 'bold',
    color: '#333',
  },
  loading: {
      flex: 1,
      justifyContent: 'center',
      alignItems: 'center'
  },
  fab: {
    position: 'absolute',
    margin: 16,
    right: 0,
    bottom: 0,
  },
});

export default ProductListScreen;

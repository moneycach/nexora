import React, { useEffect, useState } from 'react';
import { View, StyleSheet, ScrollView, Image } from 'react-native';
import { Appbar, Text, Button, Divider, useTheme, DataTable, Card } from 'react-native-paper';
import { productApi } from '../api/client';

const ProductDetailsScreen = ({ route, navigation }) => {
  const { productId, product: initialProduct } = route.params;
  const [product, setProduct] = useState(initialProduct || null);
  const [loading, setLoading] = useState(!initialProduct);
  const theme = useTheme();

  useEffect(() => {
    const fetchProduct = async () => {
      if (!productId) return;
      try {
        const data = await productApi.get(productId);
        setProduct(data);
      } catch (error) {
        console.error(error);
      } finally {
        setLoading(false);
      }
    };

    fetchProduct();
  }, [productId]);

  if (!product) {
      return (
          <View style={styles.loadingContainer}>
              <Text>Carregando...</Text>
          </View>
      )
  }

  return (
    <View style={styles.container}>
      <Appbar.Header style={{ backgroundColor: theme.colors.primary }}>
        <Appbar.BackAction onPress={() => navigation.goBack()} color="white" />
        <Appbar.Content title={product.name} subtitle={`SKU: ${product.sku}`} color="white" />
      </Appbar.Header>

      <ScrollView contentContainerStyle={styles.content}>
        <Card style={styles.card}>
            {product.image ? (
                <Card.Cover source={{ uri: product.image }} />
            ) : (
                <View style={[styles.placeholderImage, { backgroundColor: theme.colors.primary }]} />
            )}
            <Card.Content style={styles.headerContent}>
                <Text style={styles.price}>R$ {product.selling_price || '0.00'}</Text>
                <Text style={styles.stock}>Estoque: {product.current_stock || 0}</Text>
            </Card.Content>
        </Card>

        <Divider style={styles.divider} />

        <View style={styles.section}>
            <Text style={styles.sectionTitle}>Detalhes</Text>
            <DataTable>
                <DataTable.Row>
                    <DataTable.Cell>Categoria</DataTable.Cell>
                    <DataTable.Cell numeric>{product.category?.name || 'N/A'}</DataTable.Cell>
                </DataTable.Row>
                <DataTable.Row>
                    <DataTable.Cell>Marca</DataTable.Cell>
                    <DataTable.Cell numeric>{product.brand?.name || 'N/A'}</DataTable.Cell>
                </DataTable.Row>
                <DataTable.Row>
                    <DataTable.Cell>Unidade</DataTable.Cell>
                    <DataTable.Cell numeric>{product.unit?.short_name || 'N/A'}</DataTable.Cell>
                </DataTable.Row>
            </DataTable>
        </View>

        {product.description && (
            <View style={styles.section}>
                <Text style={styles.sectionTitle}>Descrição</Text>
                <Text style={styles.description}>{product.description}</Text>
            </View>
        )}

      </ScrollView>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f4f6f9',
  },
  loadingContainer: {
      flex: 1,
      justifyContent: 'center',
      alignItems: 'center'
  },
  content: {
    paddingBottom: 20,
  },
  card: {
      marginBottom: 10,
  },
  placeholderImage: {
      height: 200,
      opacity: 0.2
  },
  headerContent: {
      flexDirection: 'row',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginTop: 10
  },
  price: {
      fontSize: 24,
      fontWeight: 'bold',
      color: '#333'
  },
  stock: {
      fontSize: 16,
      color: '#666'
  },
  divider: {
      marginVertical: 10
  },
  section: {
      padding: 15,
      backgroundColor: 'white',
      marginBottom: 10
  },
  sectionTitle: {
      fontSize: 18,
      fontWeight: 'bold',
      marginBottom: 10,
      color: '#444'
  },
  description: {
      lineHeight: 20,
      color: '#555'
  }
});

export default ProductDetailsScreen;

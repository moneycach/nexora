import React, { createContext, useContext, useEffect, useState } from 'react';
import { NetInfo } from 'react-native'; // Mocked or need install
import { sync } from '../services/SyncService';
import { subscribeToChannel } from '../services/WebSocketService';

const SyncContext = createContext({});

export const useSync = () => useContext(SyncContext);

export const SyncProvider = ({ children }) => {
  const [isOnline, setIsOnline] = useState(true);
  const [lastSync, setLastSync] = useState(null);
  const [syncStatus, setSyncStatus] = useState('idle'); // idle, syncing, error

  useEffect(() => {
    // Initial Sync
    performSync();

    // Listen for WebSocket updates
    const channel = subscribeToChannel('business.1', 'product.updated', (data) => {
        console.log('Real-time update received:', data);
        // Trigger sync or update local DB directly
        performSync(); 
    });

    return () => {
        // cleanup channel
    };
  }, []);

  const performSync = async () => {
    if (syncStatus === 'syncing') return;
    
    setSyncStatus('syncing');
    try {
      await sync();
      setLastSync(new Date());
      setSyncStatus('idle');
    } catch (e) {
      console.error(e);
      setSyncStatus('error');
    }
  };

  return (
    <SyncContext.Provider value={{ isOnline, lastSync, syncStatus, performSync }}>
      {children}
    </SyncContext.Provider>
  );
};

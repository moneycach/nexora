import { synchronize } from '@nozbe/watermelondb/sync';
import { database } from '../database';
import { syncApi } from '../api/client';

export async function sync() {
  try {
    await synchronize({
      database,
      pullChanges: async ({ lastPulledAt, schemaVersion, migration }) => {
        const response = await syncApi.pull(lastPulledAt);
        if (!response.success) {
          throw new Error('Sync pull failed');
        }
        
        // Ensure response structure matches WatermelonDB expectations
        // { changes: { products: { created: [], updated: [], deleted: [] } }, timestamp: 123123 }
        const { changes, timestamp } = response.data; 
        return { changes, timestamp };
      },
      pushChanges: async ({ changes, lastPulledAt }) => {
        const response = await syncApi.push(changes);
        if (!response.success) {
           throw new Error('Sync push failed');
        }
      },
      migrationsEnabledAtVersion: 1,
    });
    console.log('Sync finished successfully');
  } catch (error) {
    console.error('Sync failed', error);
  }
}

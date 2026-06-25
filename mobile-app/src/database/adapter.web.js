import LokiJSAdapter from '@nozbe/watermelondb/adapters/lokijs'
import { mySchema } from './schema'

export const adapter = new LokiJSAdapter({
  schema: mySchema,
  // (You might want to comment out this line if you are using the default system database)
  // dbName: 'nexora_db',
  useWebWorker: false,
  useIncrementalIndexedDB: true,
  onSetUpError: error => {
    // Database failed to load -- offer the user to reload the app or log out
    console.error('Database failed to load', error)
  }
})

import SQLiteAdapter from '@nozbe/watermelondb/adapters/sqlite'
import { mySchema } from './schema'

export const adapter = new SQLiteAdapter({
  schema: mySchema,
  // (You might want to comment out this line if you are using the default system database)
  // dbName: 'nexora_db',
  // (You might want to enable jsi for better performance)
  // jsi: true, 
  onSetUpError: error => {
    // Database failed to load -- offer the user to reload the app or log out
    console.error('Database failed to load', error)
  }
})

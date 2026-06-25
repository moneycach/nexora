import { Database } from '@nozbe/watermelondb'
import { adapter } from './adapter'

import { Product, Transaction } from './models'

// Then, make a Watermelon database from it!
export const database = new Database({
  adapter,
  modelClasses: [
    Product,
    Transaction,
  ],
})

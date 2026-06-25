import { Model } from '@nozbe/watermelondb'
import { field, date, readonly } from '@nozbe/watermelondb/decorators'

export class Product extends Model {
  static table = 'products'

  @field('name') name
  @field('sku') sku
  @field('image') image
  @field('description') description
  @readonly @date('created_at') createdAt
  @readonly @date('updated_at') updatedAt
}

export class Transaction extends Model {
  static table = 'transactions'

  @field('total_amount') totalAmount
  @field('status') status
  @date('transaction_date') transactionDate
  @readonly @date('created_at') createdAt
  @readonly @date('updated_at') updatedAt
}

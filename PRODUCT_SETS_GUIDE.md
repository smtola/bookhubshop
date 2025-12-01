# Product Sets Usage Guide

## What are Product Sets?

Product Sets allow you to bundle multiple individual products together. When you sell the set, stock is automatically deducted from each individual product in the set.

---

## Example Scenario

You want to create a "Starter Kit" that contains:
- Product A (1 unit)
- Product B (2 units) 
- Product C (1 unit)

---

## Step-by-Step Setup

### Step 1: Create Individual Products (if they don't exist)

1. Go to **Products** in your admin panel
2. Click **Create Product**
3. Fill in the details:
   - **Name**: Product A
   - **Sale Type**: Individual (One by One)
   - **Stock Available**: 200
   - Add other details (price, category, etc.)
4. Click **Save**
5. Repeat for Product B and Product C

### Step 2: Create the Set Product

1. Go to **Products** → **Create Product**
2. Fill in the details:
   - **Name**: Starter Kit
   - **Sale Type**: Set
   - **Stock Available**: Will show 0 and be disabled (set products use stock from linked products)
   - **Items Per Set**: Leave as 1 (or leave empty)
3. Scroll down to **"Linked Products (For Sets)"** section

### Step 3: Add Products to the Set

1. Click **"Add Item"** button
2. Select **Product**: Choose "Product A"
3. Enter **Quantity per Set**: 1
4. Click **"Add Item"** again
5. Select **Product**: Choose "Product B"
6. Enter **Quantity per Set**: 2
7. Click **"Add Item"** again
8. Select **Product**: Choose "Product C"
9. Enter **Quantity per Set**: 1
10. Click **Save**

---

## How It Works in POS

### Visual Guide:

```
┌─────────────────────────────────────┐
│  Product Cards Display              │
├─────────────────────────────────────┤
│  📦 Starter Kit                     │
│  Price: KHR 100                     │
│  [Purple badge: "1 items per set"] │
│  Stock: 50 available                │
│  [Add to Cart Button]               │
└─────────────────────────────────────┘
```

### When you add to cart:

1. System checks stock of EACH linked product
2. Calculates minimum sets available:
   - Product A: 200 available → 200 sets possible
   - Product B: 100 available → 50 sets possible (100 ÷ 2)
   - Product C: 50 available → 50 sets possible
   - **Result: Maximum 50 sets can be added to cart**

### In the Cart:

```
┌─────────────────────────────────────────────┐
│ Cart                                        │
├─────────────────────────────────────────────┤
│ 📦 Starter Kit                              │
│ KHR 100                                     │
│ 3 items/set                                 │
│ Product A × 1, Product B × 2, Product C × 1│
│ [-] 1 [+]                           KHR 100 │
└─────────────────────────────────────────────┘
```

### When you checkout:

Selling 1 "Starter Kit" deducts stock from:
- Product A: -1 (from 200 → 199)
- Product B: -2 (from 100 → 98)
- Product C: -1 (from 50 → 49)

---

## Important Notes

### ✅ DO:
- Create individual products first
- Set "Sale Type" to **Individual** for standalone products
- Set "Sale Type" to **Set** for bundle products
- Link all products that should be included in the set
- Check stock availability before selling sets

### ❌ DON'T:
- Add individual products to a set in the cart
- Set individual products' "Sale Type" to "Set" (unless they are actual sets)
- Forget to save after linking products
- Delete individual products that are linked to active sets

---

## Troubleshooting

### "Set shows 0 available" in POS
**Solution**: Check if linked products have stock. The system shows the minimum available sets.

### "Error when adding to cart"
**Solution**: Make sure all linked products have sufficient stock.

### "Stock not deducting correctly"
**Solution**: 
1. Verify products are properly linked in the set
2. Check Stock Movements to see detailed deductions
3. Ensure "Sale Type" is set to "Set" for the bundle product

---

## Advanced: Different Quantities

You can set different quantities for each product in a set:

- Product A: 1 per set
- Product B: 2 per set  
- Product C: 3 per set

When selling 5 sets:
- Product A: -5 units (1 × 5)
- Product B: -10 units (2 × 5)
- Product C: -15 units (3 × 5)

---

## Quick Reference

**Creating a Set**: Products → Create → Sale Type: Set → Add Linked Products

**Checking Set Contents**: Go to Products → Edit Set → Scroll to "Linked Products"

**POS Usage**: Add Set to Cart → Stock automatically calculated → Checkout

**Stock Deduction**: Happens automatically on all linked products

---

## Support

If you need help:
1. Check the Product Sets section in Products admin
2. Look at Stock Movements to verify deductions
3. Review this guide for common issues


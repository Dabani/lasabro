import { describe, expect, it } from 'vitest';
import { iconFor } from './icons';
import SHIPPED from './menu-icons.fixture.json';

// Every icon name seeded into menu_items by bundles 17 to 28 must resolve to a real icon, not the fallback circle.
const SEEDED = ['IconCalendarEvent', 'IconDoor', 'IconChecklist', 'IconConfetti', 'IconShoppingCart', 'IconClipboardList', 'IconBuildingStore', 'IconTruckDelivery', 'IconFileInvoice', 'IconScale'];

describe('menu icons', () => {
  const fallback = iconFor('IconDoesNotExist');
  it.each(SEEDED)('%s is mapped', (name) => { expect(iconFor(name)).not.toBe(fallback); });
  // T-03: every icon name of the shipped 1.0.0 menu.
  it.each(SHIPPED as string[])('shipped menu icon %s is mapped', (name) => { expect(iconFor(name)).not.toBe(fallback); });
});

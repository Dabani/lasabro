import { describe, expect, it } from 'vitest';
import { ICON_NAMES, iconFor } from './icons';
import SHIPPED from './menu-icons.fixture.json';

// Every icon name seeded into menu_items by bundles 17 to 28 must resolve to a real icon, not the fallback circle.
const SEEDED = ['IconCalendarEvent', 'IconDoor', 'IconChecklist', 'IconConfetti', 'IconShoppingCart', 'IconClipboardList', 'IconBuildingStore', 'IconTruckDelivery', 'IconFileInvoice', 'IconScale'];

describe('menu icons', () => {
  const fallback = iconFor('IconDoesNotExist');
  it.each(SEEDED)('%s is mapped', (name) => { expect(iconFor(name)).not.toBe(fallback); });
  // T-03: every icon name of the shipped 1.0.0 menu.
  it.each(SHIPPED as string[])('shipped menu icon %s is mapped', (name) => { expect(iconFor(name)).not.toBe(fallback); });
  // 9.10: the icons the shell and the Studio add, and the list the Studio offers.
  const ADDED = ['IconStar', 'IconStarFilled', 'IconSearch', 'IconExternalLink', 'IconLayoutSidebar', 'IconLayoutSidebarLeftCollapse', 'IconLayoutSidebarLeftExpand', 'IconChevronLeft', 'IconChevronRight', 'IconBookmark', 'IconFolder', 'IconFile', 'IconLink', 'IconWorld', 'IconBuilding', 'IconChartBar', 'IconChartPie', 'IconCalendar', 'IconMail', 'IconPhone', 'IconMessage', 'IconHelp', 'IconInfoCircle', 'IconTool', 'IconLock', 'IconDatabase', 'IconCloud', 'IconDownload', 'IconUpload', 'IconPrinter', 'IconReport', 'IconClipboard', 'IconBriefcase', 'IconHome', 'IconTruck', 'IconCreditCard', 'IconReceipt', 'IconTag', 'IconBell', 'IconBulb', 'IconFlag', 'IconHeart'];
  it.each(ADDED)('%s is mapped', (name) => { expect(iconFor(name)).not.toBe(fallback); });

  it('ICON_NAMES is sorted, has no duplicates, and every entry resolves to a real icon', () => {
    expect([...ICON_NAMES]).toEqual([...ICON_NAMES].sort());
    expect(new Set(ICON_NAMES).size).toBe(ICON_NAMES.length);
    for (const name of [...ADDED, ...SEEDED, ...(SHIPPED as string[])]) expect(ICON_NAMES).toContain(name);
    for (const name of ICON_NAMES) expect(iconFor(name)).not.toBe(fallback);
  });
});

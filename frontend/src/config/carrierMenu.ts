import {
  Bell,
  Box,
  ChatDotRound,
  DataLine,
  Document,
  Guide,
  Location,
  MapLocation,
  Odometer,
  Place,
  Promotion,
  Sell,
  Tickets,
  User,
  UserFilled,
  Van,
} from '@element-plus/icons-vue'
import type { MenuGroup } from './menu'

/** Carrier panel sidebar. Items without a `route` are not built yet ("soon"). */
export const CARRIER_MENU: MenuGroup[] = [
  { key: 'main', items: [{ key: 'dashboard', icon: DataLine, route: 'carrier-home' }] },
  {
    key: 'hiring',
    items: [
      { key: 'vacancies', icon: Document, route: 'carrier-vacancies' },
      { key: 'applications', icon: UserFilled, route: 'carrier-applications' },
      { key: 'employees', icon: User, route: 'carrier-employees' },
    ],
  },
  {
    key: 'fleet',
    items: [
      { key: 'vehicles', icon: Van, route: 'carrier-vehicles' },
      { key: 'trip_jobs', icon: Guide, route: 'carrier-trip-jobs' },
      { key: 'checkpoints', icon: MapLocation, route: 'carrier-checkpoints' },
      { key: 'fuel_stations', icon: Odometer, route: 'carrier-fuel-stations' },
      { key: 'parkings', icon: Place, route: 'carrier-parkings' },
    ],
  },
  {
    key: 'market',
    items: [
      { key: 'cargos', icon: Box, route: 'carrier-cargos' },
      { key: 'assignments', icon: Location, route: 'carrier-assignments' },
      { key: 'transport_offers', icon: Promotion, route: 'carrier-transport-offers' },
      { key: 'truck_market', icon: Sell, route: 'carrier-truck-market' },
    ],
  },
  {
    key: 'communication',
    items: [
      { key: 'chat', icon: ChatDotRound, route: 'carrier-chat' },
      { key: 'notifications', icon: Bell, route: 'carrier-notifications' },
      { key: 'reviews', icon: Tickets, route: 'carrier-reviews' },
    ],
  },
]

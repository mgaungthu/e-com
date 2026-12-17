import { api } from "@/api/client";

export type Settings = {
    pickup_enabled: boolean;
    pickup_shop_name: string;
    pickup_shop_address: string;
    pickup_shop_phone: string;
    pickup_opening_hours: string;
    pickup_google_maps_url: string;
    pickup_instructions: string;
    store_name: string;
    support_email: string;
    support_phone: string;
    currency: "MMK";
    timezone: string;
    order_prefix: string;
    default_low_stock_threshold: number;
    tax_rate: number;
    shipping_fee: number;
    checkout_discount_enabled: boolean;
    checkout_discount_percent: number;
};

export const settingApi = {
    get: async (): Promise<{ data: Settings }> =>
        (await api.get("/admin/settings")).data,
    update: async (settings: Settings) =>
        (await api.put("/admin/settings", settings)).data,
};
import { OrderList } from '@/components/order-list';
import {
    index as ordersIndex,
    refund as refundOrder,
} from '@/routes/admin/orders';
import type { OrderSummary, Paginated } from '@/types';

type Props = {
    orders: Paginated<OrderSummary>;
    filters: {
        status: string;
        search: string;
    };
    statuses: string[];
};

export default function AdminOrders(props: Props) {
    return (
        <OrderList
            {...props}
            title="Pesanan"
            description="Pantau seluruh pesanan dan proses refund untuk event di portal."
            indexUrl={ordersIndex.url()}
            refundUrl={(id) => refundOrder.url(id)}
        />
    );
}

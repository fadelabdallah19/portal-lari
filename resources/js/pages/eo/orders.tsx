import { OrderList } from '@/components/order-list';
import {
    index as ordersIndex,
    refund as refundOrder,
} from '@/routes/eo/orders';
import type { OrderSummary, Paginated } from '@/types';

type Props = {
    orders: Paginated<OrderSummary>;
    filters: {
        status: string;
        search: string;
    };
    statuses: string[];
};

export default function EoOrders(props: Props) {
    return (
        <OrderList
            {...props}
            title="Pesanan"
            description="Pantau pembayaran dan tandai refund manual untuk event yang kamu kelola."
            indexUrl={ordersIndex.url()}
            refundUrl={(id) => refundOrder.url(id)}
        />
    );
}

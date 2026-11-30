import { Users } from 'lucide-react';
import AdminVisitorsTable from './AdminVisitorsTable';

export const metadata = {
    title: 'Laporan - Admin PA Karawang',
    description: 'Kelola data dan cetak laporan pengunjung PA Karawang.',
};

export default async function VisitorsPage({
    searchParams,
}: {
    searchParams: Promise<{ tab?: string }>;
}) {
    const resolvedParams = await searchParams;
    return (
        <AdminVisitorsTable 
            key={resolvedParams.tab || 'scanned'} 
            initialTab={resolvedParams.tab === 'pending' ? 'pending' : 'scanned'} 
        />
    );
}

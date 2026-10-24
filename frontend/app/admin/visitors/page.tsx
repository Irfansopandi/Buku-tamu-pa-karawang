import { Users } from 'lucide-react';
import AdminVisitorsTable from './AdminVisitorsTable';

export const metadata = {
    title: 'Laporan - Admin PA Karawang',
    description: 'Kelola data dan cetak laporan pengunjung PA Karawang.',
};

export default function VisitorsPage({ searchParams }: { searchParams: { tab?: string } }) {
    return (
        <AdminVisitorsTable 
            key={searchParams.tab || 'scanned'} 
            initialTab={searchParams.tab === 'pending' ? 'pending' : 'scanned'} 
        />
    );
}

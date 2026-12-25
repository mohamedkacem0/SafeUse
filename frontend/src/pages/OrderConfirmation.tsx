import React, { useEffect, useState } from 'react';
import { useLocation, Link } from 'react-router-dom';
import Navbar from '../components/NavigationList';  
import Footer from '../components/Footer';
import { CheckCircle, Package } from 'lucide-react';

 
interface Product {
  id: string | number;
  name: string;
  price: number;
  quantity: number;
  image?: string;
  
}

interface LocationState {
  orderId: string;
  items: Product[];
  total: number;
  paymentDate: string;
  shippingAddress?: {
    name: string;
    address: string;
    city: string;
    postalCode: string;
    country: string;
  };
}

const navLinks = [
  { name: 'Home', path: '/' },
  { name: 'Substances', path: '/sustancias' },
  { name: 'Advice', path: '/advice' },
  { name: 'Shop', path: '/Shop' },
  { name: 'Contact', path: '/contact' },
  { name: 'Log in/Sign up', path: '/login' },
];

const OrderConfirmation: React.FC = () => {
  const location = useLocation();
  const state = location.state as LocationState | null;

  // Order number from our database. null until the server has checked the payment
  const [savedOrderId, setSavedOrderId] = useState<number | null>(null);
  const [orderError, setOrderError] = useState<string | null>(null);

  useEffect(() => {
    const createOrderInBackend = async () => {
      if (!state?.shippingAddress) return;
      const { address, city, postalCode } = state.shippingAddress;

      try {
        // Sending the same payment twice is safe: the server returns the same order
        const response = await fetch('/api/order/create', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ paymentIntentId: state.orderId, address, city, postalCode }),
          credentials: 'include',
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.error);
        }
        setSavedOrderId(data.orderId);
        window.dispatchEvent(new CustomEvent('cartUpdated'));
      } catch (error) {
        console.error('Error creating order:', error);
        setOrderError((error instanceof Error && error.message) || 'We could not save your order.');
      }
    };

    createOrderInBackend();
  }, [state]);

  if (!state) {
    return (
      <div className="flex flex-col min-h-screen">
        <Navbar links={navLinks} />
        <main className="flex-grow container mx-auto px-4 py-8 text-center">
          <h1 className="text-2xl font-semibold text-red-600">Error</h1>
          <p className="mt-4">No se encontraron detalles del pedido. Por favor, vuelve a la página de inicio.</p>
          <Link to="/" className="mt-6 inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded">
            Ir a Inicio
          </Link>
        </main>
        <Footer />
      </div>
    );
  }

  if (orderError) {
    return (
      <div className="flex flex-col min-h-screen">
        <Navbar links={navLinks} />
        <main className="flex-grow container mx-auto px-4 py-8 text-center" role="alert">
          <h1 className="text-2xl font-semibold text-red-600">Your order was not saved</h1>
          <p className="mt-4">{orderError}</p>
          <p className="mt-2 text-sm text-gray-600">Payment reference: {state.orderId}</p>
          <Link to="/cart" className="mt-6 inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded">
            Back to cart
          </Link>
        </main>
        <Footer />
      </div>
    );
  }

  const { items, total, paymentDate, shippingAddress } = state;

  return (
    <div className="flex flex-col min-h-screen bg-gray-50">
      <Navbar links={navLinks} />
      <main className="flex-grow container mx-auto px-4 py-12">
        <div className="bg-white shadow-xl rounded-lg p-8 md:p-12 max-w-2xl mx-auto">
          <div className="text-center mb-8">
            <CheckCircle className="w-16 h-16 text-green-500 mx-auto mb-4" />
            <h1 className="text-3xl font-bold text-gray-800">Your purchase has been successfully completed!</h1>
            <p className="text-gray-600 mt-2">Thank you for your order. We have received your payment.</p>
          </div>

          <div className="bg-gray-100 p-6 rounded-lg mb-8">
            <h2 className="text-xl font-semibold text-gray-700 mb-3">Order Summary</h2>
            <div className="space-y-2 text-sm text-gray-600">
              <p><strong>Order number:</strong> {savedOrderId ?? 'Saving your order...'}</p>
              <p><strong>Date:</strong> {new Date(paymentDate).toLocaleDateString('es-ES', { year: 'numeric', month: 'long', day: 'numeric' })} - {new Date(paymentDate).toLocaleTimeString('es-ES')}</p>
              <p className="text-lg font-bold text-gray-800"><strong>Total:</strong> {total.toLocaleString('es-ES', { style: 'currency', currency: 'EUR' })}</p>
            </div>
          </div>

          {shippingAddress && (
            <div className="mb-8">
              <h3 className="text-lg font-semibold text-gray-700 mb-2">Order Adress</h3>
              <div className="text-sm text-gray-600 bg-white p-4 border rounded-md">
                <p>{shippingAddress.name}</p>
                <p>{shippingAddress.address}</p>
                <p>{shippingAddress.city}, {shippingAddress.postalCode}</p>
                <p>{shippingAddress.country}</p>
              </div>
            </div>
          )}

          <div>
            <h3 className="text-lg font-semibold text-gray-700 mb-3 flex items-center">
              <Package size={20} className="mr-2" /> Products Purchased
            </h3>
            <ul className="divide-y divide-gray-200 border rounded-md">
              {items.map((item) => (
                <li key={item.id} className="p-4 flex justify-between items-center">
                  <div>
                    <p className="font-semibold text-gray-800">{item.name}</p>
                    <p className="text-xs text-gray-500">Quantity: {item.quantity}</p>
                  </div>
                  <p className="text-gray-700 font-medium">
                    {(item.price * item.quantity).toLocaleString('es-ES', { style: 'currency', currency: 'EUR' })}
                  </p>
                </li>
              ))}
            </ul>
          </div>

          <div className="text-center mt-10">
            <Link 
              to="/"
              className="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-md text-sm transition duration-150 ease-in-out"
            >
              Continue Shopping
            </Link>
            <Link 
              to="/my-orders"
              className="ml-4 bg-emerald-600 hover:bg-gray-300 text-white font-semibold py-3 px-6 rounded-md text-sm transition duration-150 ease-in-out"
            >
              My orders
            </Link> 
          </div>
        </div>
      </main>
      <Footer />
    </div>
  );
};

export default OrderConfirmation;

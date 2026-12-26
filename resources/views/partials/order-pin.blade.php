@if(isset($order->delivery_latitude, $order->delivery_longitude))
    <br><a class="text-link" target="_blank" rel="noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ $order->delivery_latitude }},{{ $order->delivery_longitude }}">Xem điểm giao trên Google Maps</a>
@endif

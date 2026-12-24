{{-- Directly in a card, the line runs to the frame of the card. --}}
<flux:separator
    :text="$subtitle"
    class="my-6 [:is([data-flux-card],[data-flux-card-body])>&]:mx-[calc(var(--flux-bleed-x)*-1)] [:is([data-flux-card],[data-flux-card-body])>&]:w-auto!"
/>

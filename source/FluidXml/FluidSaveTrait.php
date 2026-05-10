<?php

namespace FluidXml;

trait FluidSaveTrait
{
        /**
         * @throws \Exception
         */
        public function save($file, $strip = false, int $options = 0): static
        {
                $status = \file_put_contents($file, $this->xml($strip, $options));

                if (! $status) {
                        throw new \Exception("The file '$file' is not writable.");
                }

                return $this;
        }

        abstract public function xml($strip = false, int $options = 0);
}
